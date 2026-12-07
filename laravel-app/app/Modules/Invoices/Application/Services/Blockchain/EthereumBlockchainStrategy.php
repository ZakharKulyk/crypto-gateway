<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Throwable;

class EthereumBlockchainStrategy implements BlockchainStrategyInterface
{
    private const WEI_PER_ETH = '1000000000000000000';

    private const MIN_TOLERANCE_WEI = '1000000000000';

    public function __construct(
        private EthereumScannerInterface $ethereumScanner
    ) {
    }

    public function fetchIncomingPayments(Invoice $invoice): array
    {
        try {
            $transactions = $this->ethereumScanner->getIncomingTransactions($invoice->wallet_address);

            Log::info('EthereumBlockchainStrategy: fetched transactions', [
                'invoice_id' => $invoice->id,
                'address' => $invoice->wallet_address,
                'tx_count' => count($transactions),
            ]);

            if (empty($transactions)) {
                return [];
            }

            $currentBlock = $this->ethereumScanner->getCurrentBlockNumber();

            $expectedWei = $this->ethToWei($invoice->amount_crypto);
            $toleranceWei = $this->calculateToleranceWei($expectedWei);

            $normalizedAddress = $this->normalizeAddress($invoice->wallet_address);


            $matchedPayments = [];

            foreach ($transactions as $tx) {
                $txHash = $tx['hash'] ?? null;
                $timestamp = $tx['timeStamp'] ?? null;
                if (!is_string($txHash) || !$this->isValidTransactionHash($txHash)) {
                    continue;
                }
                if (is_numeric($timestamp) && $invoice->created_at && (int) $timestamp < $invoice->created_at->timestamp) {
                    continue;
                }

                if (!$this->isIncomingToAddress($tx, $normalizedAddress)) {
                    continue;
                }


                $receivedWei = $this->parseWeiValue($tx['value'] ?? null);

                if ($receivedWei === null) {
                    Log::warning('Ethereum transaction has unparseable value', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                        'raw_value' => $tx['value'] ?? null,
                    ]);
                    continue;
                }

                $delta = $this->bcAbsDiff($receivedWei, $expectedWei);

                if (bccomp($delta, $toleranceWei) > 0) {
                    Log::info('Ethereum payment amount mismatch', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                        'expected_wei' => $expectedWei,
                        'received_wei' => $receivedWei,
                        'tolerance_wei' => $toleranceWei,
                    ]);
                    continue;
                }

                $txBlockNumber = $this->parseBlockNumber($tx['blockNumber'] ?? null);

                if ($txBlockNumber === null) {
                    Log::info('Ethereum payment matched but still pending (no block yet)', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                    ]);

                    $matchedPayments[] = [
                        'tx_hash' => $txHash,
                        'from_address' => $tx['from'] ?? 'unknown',
                        'to_address' => $tx['to'] ?? $invoice->wallet_address,
                        'amount_received' => $this->weiToEth($receivedWei),
                        'confirmations' => 0,
                    ];
                    continue;
                }

                $confirmations = max(0, $currentBlock - $txBlockNumber + 1);

                Log::info('Ethereum payment matched', [
                    'invoice_id' => $invoice->id,
                    'tx_hash' => $txHash,
                    'received_wei' => $receivedWei,
                    'block_number' => $txBlockNumber,
                    'current_block' => $currentBlock,
                    'confirmations' => $confirmations,
                ]);

                $matchedPayments[] = [
                    'tx_hash' => $txHash,
                    'from_address' => $tx['from'] ?? 'unknown',
                    'to_address' => $tx['to'] ?? $invoice->wallet_address,
                    'amount_received' => $this->weiToEth($receivedWei),
                    'confirmations' => $confirmations,
                ];
            }

            return $matchedPayments;
        } catch (Throwable $e) {
            Log::error('EthereumBlockchainStrategy failed', [
                'invoice_id' => $invoice->id ?? null,
                'message' => $e->getMessage(),
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    private function isValidTransactionHash(string $txHash): bool
    {
        return preg_match('/^0x[0-9a-f]{64}$/iD', $txHash) === 1;
    }

    private function parseWeiValue(mixed $raw): ?string
    {
        if (!is_string($raw) && !is_int($raw)) {
            return null;
        }

        $raw = (string)$raw;

        if (!ctype_digit($raw)) {
            return null;
        }

        return $raw;
    }

    private function parseBlockNumber(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (!is_string($raw) && !is_int($raw)) {
            return null;
        }

        return (int)$raw;
    }

    private function isIncomingToAddress(array $tx, string $normalizedAddress): bool
    {
        $to = $tx['to'] ?? null;

        if (!is_string($to) || $to === '') {
            return false;
        }

        return $this->normalizeAddress($to) === $normalizedAddress;
    }

    private function normalizeAddress(string $address): string
    {
        return strtolower(trim($address));
    }

    private function calculateToleranceWei(string $expectedWei): string
    {
        $relativeTolerance = bcdiv($expectedWei, '1000', 0);

        return bccomp($relativeTolerance, self::MIN_TOLERANCE_WEI) > 0
            ? $relativeTolerance
            : self::MIN_TOLERANCE_WEI;
    }

    private function bcAbsDiff(string $a, string $b): string
    {
        $diff = bcsub($a, $b);

        return bccomp($diff, '0') < 0 ? bcsub('0', $diff) : $diff;
    }

    private function ethToWei(string $eth): string
    {
        return bcmul($eth, self::WEI_PER_ETH, 0);
    }

    private function weiToEth(string $wei): float
    {
        return (float)bcdiv($wei, self::WEI_PER_ETH, 18);
    }
}
