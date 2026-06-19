<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

interface EthereumScannerInterface
{
    /**
     * get list of transaction according to wallet address
     * * @param string $address
     * @return array<int, array{
     * hash: string,
     * from: string,
     * to: string,
     * value: string,
     * blockNumber: string
     * }>
     */
    public function getIncomingTransactions(string $address): array;

    /**
     * get current block number
     * @return int
     */
    public function getCurrentBlockNumber(): int;
}
