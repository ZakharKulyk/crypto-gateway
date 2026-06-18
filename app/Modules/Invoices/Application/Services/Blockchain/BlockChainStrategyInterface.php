<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;

interface BlockChainStrategyInterface
{

    /**
     * Scans the blockchain and returns an array of standardized objects
     * with information about incoming transactions that match the invoice criteria.
     *
     * @return array<int, array{
     *     tx_hash: string,
     *     from_address: string,
     *     to_address: string,
     *     amount_received: float,
     *     confirmations: int
     * }>
     */
    public function fetchIncomingPayments(Invoice $invoice): array;

}
