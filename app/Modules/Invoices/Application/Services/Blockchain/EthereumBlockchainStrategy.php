<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;

class EthereumBlockchainStrategy implements BlockchainStrategyInterface
{
    public function __construct(
        private EthereumScannerInterface $ethereumScanner
    )
    {
    }

    public function fetchIncomingPayments(Invoice $invoice): array
    {
        //getting current transaction and current block number
        $transactions = $this->ethereumScanner->getIncomingTransactions($invoice->wallet_address);
        $currentBlock = $this->ethereumScanner->getCurrentBlockNumber();

        $matchedPayments = [];

        foreach ($transactions as $tx) {
            // convert from wei into eth
            $txValueEth = (float)$tx['value'] / 1e18;

            // threshold is +-0.1%
            $expectedAmount = (float)$invoice->amount_crypto;
            $delta = abs($txValueEth - $expectedAmount);
            $maxAllowedDelta = $expectedAmount * 0.001;

            if ($delta > $maxAllowedDelta) {
                continue; // Skip transactions that don't match the expected amount within the threshold
            }

            // calculate confirmations
            $confirmations = $currentBlock - (int)$tx['blockNumber'];

            $matchedPayments[] = [
                'tx_hash' => $tx['hash'],
                'from_address' => $tx['from'],
                'to_address' => $tx['to'],
                'amount_received' => $txValueEth,
                'confirmations' => max(0, $confirmations),
            ];
        }

        return $matchedPayments;
    }
}
