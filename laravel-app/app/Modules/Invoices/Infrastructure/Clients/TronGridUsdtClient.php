<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Infrastructure\Clients;

use App\Modules\Invoices\Application\Services\Blockchain\TronScannerInterface;
use App\Modules\Invoices\Domain\Exceptions\TronGridHttpException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * TronGrid HTTP API client for reading TRC-20 transfers and chain state.
 *
 * Network selection mirrors BlockstreamBitcoinClient: one config key
 * (`services.tron.network`), one match() that resolves the base URL.
 *
 * Endpoints used:
 * - GET /v1/accounts/{address}/transactions/trc20  (decoded transfer list, supports contract_address filter)
 * - POST /wallet/getnowblock                        (current chain height)
 *
 * Testnet endpoints (Nile, Shasta) do not require an API key. Mainnet
 * benefits from one (TRON-PRO-API-KEY header) for higher rate limits,
 * configured optionally via services.tron.api_key.
 */
class TronGridUsdtClient implements TronScannerInterface
{
    private string $baseUrl;
    private ?string $apiKey;

    public function __construct()
    {
        $network = config('services.tron.network', 'nile');
        $this->apiKey = config('services.tron.api_key');

        $this->baseUrl = match (strtolower($network)) {
            'mainnet' => 'https://api.trongrid.io',
            'nile' => 'https://nile.trongrid.io',
            'shasta' => 'https://api.shasta.trongrid.io',
            default => throw new RuntimeException("Unsupported Tron network: {$network}"),
        };

        Log::info('TronGridUsdtClient initialized', [
            'network' => $network,
            'base_url' => $this->baseUrl,
        ]);
    }

    public function getIncomingTrc20Transfers(string $address, string $contractAddress): array
    {
        $response = $this->httpClient()
            ->get("{$this->baseUrl}/v1/accounts/{$address}/transactions/trc20", [
                'limit' => 200,
                'contract_address' => $contractAddress,
            ]);

        if ($response->failed()) {
            throw new TronGridHttpException(
                status: $response->status(),
                body: $response->body(),
                message: "TronGrid TRC-20 transfer fetch failed with status: {$response->status()}"
            );
        }

        $payload = $response->json();

        if (!is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
            Log::warning('TronGrid returned unexpected payload shape for trc20 transfers', [
                'address' => $address,
                'contract_address' => $contractAddress,
                'raw_body' => $response->body(),
            ]);

            return [];
        }

        return $payload['data'];
    }

    public function getTransactionInfo(string $transactionId): ?array
    {
        $response = $this->httpClient()
            ->post("{$this->baseUrl}/wallet/gettransactioninfobyid", [
                'value' => $transactionId,
            ]);

        if ($response->failed()) {
            Log::warning('TronGrid gettransactioninfobyid failed', [
                'transaction_id' => $transactionId,
                'status' => $response->status(),
            ]);

            return null;
        }

        $payload = $response->json();

        if (!is_array($payload) || !isset($payload['blockNumber'])) {
            return null;
        }

        return [
            'block_number' => (int) $payload['blockNumber'],
            'success' => ($payload['receipt']['result'] ?? null) === 'SUCCESS',
        ];
    }

    public function getCurrentBlockNumber(): int
    {
        try {
            $response = $this->httpClient()
                ->post("{$this->baseUrl}/wallet/getnowblock");

            if ($response->failed()) {
                throw new RuntimeException("TronGrid getnowblock failed with status: {$response->status()}");
            }

            $blockNumber = $response->json('block_header.raw_data.number');

            if (!is_int($blockNumber)) {
                throw new RuntimeException('TronGrid getnowblock response missing block_header.raw_data.number');
            }

            return $blockNumber;
        } catch (Throwable $e) {
            Log::error('TronGridUsdtClient failed to fetch current block number: ' . $e->getMessage());
            throw $e;
        }
    }

    private function httpClient(): PendingRequest
    {
        $client = Http::retry(3, 100)->timeout(10)->throw(null);

        if ($this->apiKey) {
            $client = $client->withHeaders(['TRON-PRO-API-KEY' => $this->apiKey]);
        }

        return $client;
    }
}
