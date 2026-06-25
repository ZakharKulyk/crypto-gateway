<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Infrastructure\Clients;

use App\Modules\Invoices\Application\Services\Blockchain\BitcoinScannerInterface;
use App\Modules\Invoices\Domain\Exceptions\BlockstreamHttpException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Esplora-compatible Bitcoin scanner client.
 *
 * NOTE: despite the class name (kept for backwards compatibility with the
 * existing DI bindings / interface), this now talks to mempool.space rather
 * than blockstream.info. Blockstream does not currently expose a public
 * testnet4 endpoint (confirmed 404 on https://blockstream.info/testnet4/api),
 * whereas mempool.space does, and both expose the same Esplora-style REST
 * API shape (vout[].scriptpubkey_address, status.confirmed, status.block_height, etc).
 *
 * If you rename this class later, just keep the interface contract intact.
 */
class MempoolBitcoinClient implements BitcoinScannerInterface
{
    private string $baseUrl;

    public function __construct()
    {
        $network = config('services.blockstream.network', 'testnet4');

        $this->baseUrl = match (strtolower($network)) {
            'mainnet' => 'https://mempool.space/api',
            'testnet4' => 'https://mempool.space/testnet4/api',
            'testnet' => 'https://mempool.space/testnet/api', // legacy testnet3, deprecated upstream
            default => throw new RuntimeException("Unsupported Bitcoin network: {$network}"),
        };

        Log::info('MempoolBitcoinClient initialized', [
            'network' => $network,
            'base_url' => $this->baseUrl,
        ]);
    }

    public function getIncomingTransactions(string $address): array
    {
        $response = Http::retry(3, 100)
            ->timeout(10)
            ->throw(null)
            ->get("{$this->baseUrl}/address/{$address}/txs");

        if ($response->failed()) {
            throw new BlockstreamHttpException(
                status: $response->status(),
                body: $response->body(),
                message: "Bitcoin explorer HTTP request failed with status: {$response->status()}"
            );
        }

        $transactions = $response->json();

        if (!is_array($transactions)) {
            Log::warning('Bitcoin explorer returned non-array/null response for address txs', [
                'address' => $address,
                'raw_body' => $response->body(),
            ]);

            return [];
        }

        return $transactions;
    }

    public function getCurrentBlockNumber(): int
    {
        try {
            $response = Http::retry(3, 100)
                ->timeout(5)
                ->throw()
                ->get("{$this->baseUrl}/blocks/tip/height");

            return (int) trim($response->body());
        } catch (Throwable $e) {
            Log::error('MempoolBitcoinClient failed to fetch current block number: ' . $e->getMessage());
            throw $e;
        }
    }
}
