<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Throwable;

class BitcoinBlockchainStrategy implements BlockchainStrategyInterface
{

    public function __construct(private BitcoinScannerInterface $bitcoinScanner)
    {
    }

    public function fetchIncomingPayments(Invoice $invoice): array
    {
        try {
            //getting incoming transaction and current block number
            $transactions = $this->bitcoinScanner->getIncomingTransactions($invoice->wallet_address);
            $currentBlock = $this->bitcoinScanner->getCurrentBlockNumber();

            $matchedPayments = [];

            foreach ($transactions as $tx) {
                $txValueBtc = 0.0;
                $addressMatched = false;

                foreach ($tx['vout'] as $output) {
                    if (isset($output['scriptpubkey_address']) && $output['scriptpubkey_address'] === $invoice->wallet_address) {

                        $txValueBtc = (float)$output['value'] / 100000000;
                        $addressMatched = true;

                        break;
                    }
                }

                if (!$addressMatched) {
                    continue;
                }

                $expectedAmount = (float)$invoice->amount_crypto;
                $delta = abs($txValueBtc - $expectedAmount);
                $maxAllowedDelta = $expectedAmount * 0.001;

                if ($delta > $maxAllowedDelta) {
                    Log::info("Bitcoin payment sum mismatch. Expected: {$expectedAmount}, Got: {$txValueBtc} in tx: {$tx['txid']}");
                    continue;
                }

                $txBlockHeight = $tx['status']['block_height'] ?? 0;

                if ($tx['status']['confirmed'] === true && $txBlockHeight > 0) {
                    $confirmations = $currentBlock - $txBlockHeight + 1;
                } else {
                    $confirmations = 0;
                }
                $matchedPayments[] = [
                    'tx_hash' => $tx['txid'],
                    'from_address' => 'bitcoin_network_vin',
                    'to_address' => $invoice->wallet_address,
                    'amount_received' => $txValueBtc,
                    'confirmations' => max(0, $confirmations),
                ];
            }

            return $matchedPayments;

        } catch (Throwable $e) {
            Log::error("BitcoinBlockchainStrategy failed for invoice [{$invoice->id}]: " . $e->getMessage());
            return [];
        }
    }
}
