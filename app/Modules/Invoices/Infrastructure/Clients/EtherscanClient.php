<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Infrastructure\Clients;

use App\Modules\Invoices\Application\Services\Blockchain\EthereumScannerInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class EtherscanClient implements EthereumScannerInterface
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        // retrieving config. for testnet we have Sepolia URL in config/services.php
        $this->baseUrl = config('services.etherscan.api_url', 'https://api-sepolia.etherscan.io/api');
        $this->apiKey = config('services.etherscan.api_key', '');
    }

    public function getIncomingTransactions(string $address): array
    {
        try {
            // 3 retries with 100ms delay between them, and a timeout of 10 seconds for each request to handle
            // Etherscan's rate limits and potential network issues
            $response = Http::retry(3, 100)
                ->timeout(10)
                ->get($this->baseUrl, [
                    'module' => 'account',
                    'action' => 'txlist',
                    'address' => $address,
                    'startblock' => 0,
                    'endblock' => 99999999,
                    'page' => 1,
                    'offset' => 50,
                    'sort' => 'desc',
                    'apikey' => $this->apiKey,
                ]);

            if ($response->failed()) {
                throw new RuntimeException("Etherscan HTTP request failed with status: " . $response->status());
            }

            $data = $response->json();

            // specifics of Etherscan (fake 200 OK when no transaction found)
            if (isset($data['status']) && $data['status'] === '0') {
                if (($data['message'] ?? '') === 'No transactions found') {
                    return [];
                }

                // if status 0, but not "No transactions found" means error of kind (banned api key, invalid address, etc.)
                throw new RuntimeException("Etherscan API Error: " . ($data['result'] ?? 'Unknown error'));
            }

            return $data['result'] ?? [];

        } catch (\Throwable $e) {
            Log::error("EtherscanClient failed to fetch transactions for address [{$address}]: " . $e->getMessage());
            throw $e;
        }
    }

    public function getCurrentBlockNumber(): int
    {
        try {
            $response = Http::retry(3, 100)
                ->timeout(5)
                ->get($this->baseUrl, [
                    'module' => 'proxy',
                    'action' => 'eth_blockNumber',
                    'apikey' => $this->apiKey,
                ]);

            if ($response->failed()) {
                throw new RuntimeException("Etherscan HTTP request failed for block number fetching.");
            }

            $data = $response->json();

            if (!isset($data['result'])) {
                throw new RuntimeException("Unexpected Etherscan response structure for block number.");
            }

            // convert HEX into  decimal
            return (int) hexdec($data['result']);

        } catch (\Throwable $e) {
            Log::error("EtherscanClient failed to fetch current block number: " . $e->getMessage());
            throw $e;
        }
    }
}
