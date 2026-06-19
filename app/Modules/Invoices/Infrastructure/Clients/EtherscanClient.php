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
    private int $chainId;

    public function __construct()
    {
        // retrieving config. for testnet we have Sepolia URL in config/services.php
        $this->baseUrl = config('services.etherscan.api_url', 'https://api.etherscan.io/v2/api');
        $this->apiKey = config('services.etherscan.api_key', '');

        $networkName = config('services.etherscan.chain', 'sepolia');

        $this->chainId = match (strtolower($networkName)) {
            'mainnet' => 1,
            'sepolia' => 11155111,
            'holesky' => 17000,
            default   => (int)$networkName,
        };
    }

    public function getIncomingTransactions(string $address): array
    {
        try {
            $response = Http::retry(3, 100)
                ->timeout(10)
                ->get($this->baseUrl, [
                    'chainid' => $this->chainId,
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

            if (isset($data['status']) && $data['status'] === '0') {
                if (($data['message'] ?? '') === 'No transactions found') {
                    return [];
                }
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
                    'chainid' => $this->chainId,
                    'module' => 'proxy',
                    'action' => 'eth_blockNumber',
                    'apikey' => $this->apiKey,
                ]);

            if ($response->failed()) {
                throw new RuntimeException("Etherscan HTTP request failed for block number fetching.");
            }

            $data = $response->json();


            if (isset($data['error'])) {
                throw new RuntimeException("Etherscan Proxy Error: " . ($data['error']['message'] ?? 'Unknown error'));
            }

            if (!isset($data['result'])) {
                throw new RuntimeException("Unexpected Etherscan response structure for block number.");
            }

            return (int)hexdec($data['result']);

        } catch (\Throwable $e) {
            Log::error("EtherscanClient failed to fetch current block number: " . $e->getMessage());
            throw $e;
        }
    }

}
