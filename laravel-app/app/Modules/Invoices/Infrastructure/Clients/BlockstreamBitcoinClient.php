<?php


declare(strict_types=1);


namespace App\Modules\Invoices\Infrastructure\Clients;

use App\Modules\Invoices\Application\Services\Blockchain\BitcoinScannerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class BlockstreamBitcoinClient implements BitcoinScannerInterface
{
    private string $baseUrl;

    public function __construct()
    {
        $network = config('services.blockstream.network', 'testnet4');

        $this->baseUrl = match (strtolower($network)) {
            'mainnet' => 'https://blockstream.info/api',
            'testnet4' => 'https://blockstream.info/testnet4/api',
            'testnet' => 'https://blockstream.info/testnet/api', // старый testnet3 если понадобится
            default => throw new RuntimeException("Unsupported Bitcoin network: {$network}"),
        };
    }

    public function getIncomingTransactions(string $address): array
    {
        try {
            $response = Http::retry(3, 100)
                ->timeout(10)
                ->get("{$this->baseUrl}/address/{$address}/txs");

            if ($response->failed()) {
                throw new RuntimeException("Blockstream HTTP request failed with status: " . $response->status());
            }

            return $response->json() ?? [];

        } catch (Throwable $e) {
            Log::error("BlockstreamBitcoinClient failed to fetch transactions for address [{$address}]: " . $e->getMessage());
            throw $e;
        }
    }

    public function getCurrentBlockNumber(): int
    {
        try {
            $response = Http::retry(3, 100)
                ->timeout(5)
                ->get("{$this->baseUrl}/blocks/tip/height");

            if ($response->failed()) {
                throw new RuntimeException("Blockstream HTTP request failed for block height fetching.");
            }
            return (int)$response->body();

        } catch (Throwable $e) {
            Log::error("BlockstreamBitcoinClient failed to fetch current block number: " . $e->getMessage());
            throw $e;
        }
    }
}
