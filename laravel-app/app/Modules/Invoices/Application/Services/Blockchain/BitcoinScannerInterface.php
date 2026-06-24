<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

interface BitcoinScannerInterface
{
    /**
     * get list of transaction according to wallet address
     * * @param string $address
     * @return array
     */
    public function getIncomingTransactions(string $address): array;

    /**
     * get actual block number in net
     * * @return int
     */
    public function getCurrentBlockNumber(): int;

}
