<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

interface TronScannerInterface
{
    /**
     * Fetch incoming TRC-20 transfers for a given wallet address, filtered
     * to a specific token contract (e.g. USDT on Nile).
     *
     * @return array<int, array<string, mixed>> Raw TronGrid transfer records.
     */
    public function getIncomingTrc20Transfers(string $address, string $contractAddress): array;


    public function getTransactionInfo(string $transactionId): ?array;


    /**
     * get current block number
     * @return int
     */
    public function getCurrentBlockNumber(): int;
}
