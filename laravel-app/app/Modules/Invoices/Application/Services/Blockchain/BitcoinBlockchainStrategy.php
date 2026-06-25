<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Throwable;

class BitcoinBlockchainStrategy implements BlockchainStrategyInterface
{
    private const SATOSHIS_PER_BTC = 100_000_000;

    /** Relative tolerance: 0.1% of the expected amount. */
    private const TOLERANCE_FRACTION = 0.001;

    /**
     * Absolute floor for tolerance, in satoshis.
     *
     * Why this exists: for small invoices (e.g. 32_403 sats), 0.1% of the
     * expected amount rounds down to 0 satoshis, which would require an
     * exact bit-for-bit match. Real-world invoices often go through a
     * fiat -> crypto rate conversion with its own rounding, so we allow a
     * small fixed floor on top of the relative tolerance.
     */
    private const MIN_TOLERANCE_SATOSHIS = 3;

    public function __construct(private BitcoinScannerInterface $bitcoinScanner) {}

    public function fetchIncomingPayments(Invoice $invoice): array
    {
        try {
            $normalizedAddress = $this->normalizeAddress($invoice->wallet_address);

            $transactions = $this->bitcoinScanner->getIncomingTransactions($invoice->wallet_address);

            Log::info('BitcoinBlockchainStrategy: fetched transactions', [
                'invoice_id' => $invoice->id,
                'address' => $invoice->wallet_address,
                'tx_count' => count($transactions),
            ]);

            if (empty($transactions)) {
                return [];
            }

            $currentBlock = $this->bitcoinScanner->getCurrentBlockNumber();

            $expectedSatoshis = $this->btcToSatoshis((float) $invoice->amount_crypto);
            $toleranceSatoshis = max(
                (int) round($expectedSatoshis * self::TOLERANCE_FRACTION),
                self::MIN_TOLERANCE_SATOSHIS
            );

            $matchedPayments = [];

            foreach ($transactions as $tx) {
                $txHash = $tx['txid'] ?? 'unknown';

                $receivedSatoshis = $this->sumOutputsToAddress($tx, $normalizedAddress);

                if ($receivedSatoshis === null) {
                    // No output in this tx pays our address at all.
                    continue;
                }

                $delta = abs($receivedSatoshis - $expectedSatoshis);

                if ($delta > $toleranceSatoshis) {
                    Log::info('Bitcoin payment amount mismatch', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                        'expected_satoshis' => $expectedSatoshis,
                        'received_satoshis' => $receivedSatoshis,
                        'tolerance_satoshis' => $toleranceSatoshis,
                    ]);
                    continue;
                }

                $confirmations = $this->calculateConfirmations($tx, $currentBlock);

                Log::info('Bitcoin payment matched', [
                    'invoice_id' => $invoice->id,
                    'tx_hash' => $txHash,
                    'received_satoshis' => $receivedSatoshis,
                    'confirmations' => $confirmations,
                ]);

                $matchedPayments[] = [
                    'tx_hash' => $tx['txid'],
                    'from_address' => 'bitcoin_network_vin',
                    'to_address' => $invoice->wallet_address,
                    'amount_received' => $this->satoshisToBtc($receivedSatoshis),
                    'confirmations' => $confirmations,
                ];
            }

            return $matchedPayments;
        } catch (Throwable $e) {
            Log::error('BitcoinBlockchainStrategy failed', [
                'invoice_id' => $invoice->id ?? null,
                'message' => $e->getMessage(),
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    /**
     * Sums all vout values paid to the given address within a single tx.
     * Returns null if no output pays the address at all (tx is irrelevant).
     */
    private function sumOutputsToAddress(array $tx, string $normalizedAddress): ?int
    {
        $total = null;

        foreach ($tx['vout'] ?? [] as $output) {
            $outputAddress = $output['scriptpubkey_address'] ?? null;

            if ($outputAddress === null) {
                continue;
            }

            if ($this->normalizeAddress($outputAddress) === $normalizedAddress) {
                $total = ($total ?? 0) + (int) $output['value'];
            }
        }

        return $total;
    }

    private function calculateConfirmations(array $tx, int $currentBlock): int
    {
        $confirmed = $tx['status']['confirmed'] ?? false;
        $blockHeight = $tx['status']['block_height'] ?? 0;

        if ($confirmed !== true || $blockHeight <= 0) {
            return 0;
        }

        return max(0, $currentBlock - $blockHeight + 1);
    }

    /**
     * Bech32 (bc1/tb1) addresses are technically case-sensitive per BIP-173,
     * but we normalize defensively in case of inconsistent storage/casing
     * upstream (DB, wallet libs, user input, etc).
     */
    private function normalizeAddress(string $address): string
    {
        return strtolower(trim($address));
    }

    private function btcToSatoshis(float $btc): int
    {
        return (int) round($btc * self::SATOSHIS_PER_BTC);
    }

    private function satoshisToBtc(int $satoshis): float
    {
        return $satoshis / self::SATOSHIS_PER_BTC;
    }
}
