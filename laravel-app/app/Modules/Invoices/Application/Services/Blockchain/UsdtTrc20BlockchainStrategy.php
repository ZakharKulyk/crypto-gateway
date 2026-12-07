<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Throwable;

class UsdtTrc20BlockchainStrategy implements BlockchainStrategyInterface
{
    private const USDT_DECIMALS = 6;
    private const USDT_UNITS_PER_TOKEN = 10 ** self::USDT_DECIMALS;


    private const TOLERANCE_FRACTION = 0.1;

    private const MIN_TOLERANCE_UNITS = 100; // 0.0001 USDT

    public function __construct(
        private TronScannerInterface $tronScanner,
        private string $usdtContractAddress,
    ) {
    }

    public function fetchIncomingPayments(Invoice $invoice): array
    {
        try {
            $normalizedAddress = $this->normalizeAddress($invoice->wallet_address);

            $transfers = $this->tronScanner->getIncomingTrc20Transfers(
                $invoice->wallet_address,
                $this->usdtContractAddress
            );

            Log::info('UsdtTrc20BlockchainStrategy: fetched transfers', [
                'invoice_id' => $invoice->id,
                'address' => $invoice->wallet_address,
                'contract_address' => $this->usdtContractAddress,
                'transfer_count' => count($transfers),
            ]);

            if (empty($transfers)) {
                return [];
            }

            $currentBlock = $this->tronScanner->getCurrentBlockNumber();

            $expectedUnits = $this->usdtToUnits((float) $invoice->amount_crypto);
            $toleranceUnits = max(
                (int) round($expectedUnits * self::TOLERANCE_FRACTION),
                self::MIN_TOLERANCE_UNITS
            );

            $matchedPayments = [];

            foreach ($transfers as $transfer) {
                $txHash = $transfer['transaction_id'] ?? null;
                $timestamp = $transfer['block_timestamp'] ?? null;
                if (!is_string($txHash) || !$this->isValidTransactionHash($txHash)) {
                    continue;
                }
                if (is_numeric($timestamp) && $invoice->created_at && (int) $timestamp < $invoice->created_at->timestamp * 1000) {
                    continue;
                }
                $eventIndex = $transfer['event_index'] ?? null;
                if ((!is_int($eventIndex) && !is_string($eventIndex)) || !ctype_digit((string) $eventIndex)) {
                    continue;
                }

                $eventIndex = ltrim((string) $eventIndex, '0') ?: '0';

                if (!$this->isIncomingToAddress($transfer, $normalizedAddress)) {
                    continue;
                }

                if (!$this->isCorrectContract($transfer)) {
                    Log::warning('USDT transfer record missing/mismatched token_info', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                    ]);
                    continue;
                }

                $receivedUnits = $this->parseAmountUnits($transfer);

                if ($receivedUnits === null) {
                    Log::warning('USDT transfer record has unparseable amount', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                        'raw_value' => $transfer['value'] ?? null,
                    ]);
                    continue;
                }

                $delta = abs($receivedUnits - $expectedUnits);

                if ($delta > $toleranceUnits) {
                    Log::info('USDT payment amount mismatch', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                        'expected_units' => $expectedUnits,
                        'received_units' => $receivedUnits,
                        'tolerance_units' => $toleranceUnits,
                    ]);
                    continue;
                }

                $txInfo = $this->tronScanner->getTransactionInfo($txHash);

                if ($txInfo === null) {
                    Log::info('USDT payment matched but tx info not yet available', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                    ]);

                    $matchedPayments[] = [
                        'tx_hash' => $txHash,
                        'event_index' => $eventIndex,
                        'from_address' => $transfer['from'] ?? 'tron_network_unknown_sender',
                        'to_address' => $invoice->wallet_address,
                        'amount_received' => $this->unitsToUsdt($receivedUnits),
                        'confirmations' => 0,
                    ];
                    continue;
                }

                if (!$txInfo['success']) {
                    Log::warning('USDT transfer transaction reverted, ignoring', [
                        'invoice_id' => $invoice->id,
                        'tx_hash' => $txHash,
                    ]);
                    continue;
                }

                $confirmations = $this->calculateConfirmations(
                    txBlockHeight: $txInfo['block_number'],
                    currentBlock: $currentBlock,
                );

                Log::info('USDT payment matched', [
                    'invoice_id' => $invoice->id,
                    'tx_hash' => $txHash,
                    'received_units' => $receivedUnits,
                    'block_number' => $txInfo['block_number'],
                    'current_block' => $currentBlock,
                    'confirmations' => $confirmations,
                ]);

                $matchedPayments[] = [
                    'tx_hash' => $txHash,
                    'event_index' => $eventIndex,
                    'from_address' => $transfer['from'] ?? 'tron_network_unknown_sender',
                    'to_address' => $invoice->wallet_address,
                    'amount_received' => $this->unitsToUsdt($receivedUnits),
                    'confirmations' => $confirmations,
                ];
            }

            return $matchedPayments;
        } catch (Throwable $e) {
            Log::error('UsdtTrc20BlockchainStrategy failed', [
                'invoice_id' => $invoice->id ?? null,
                'message' => $e->getMessage(),
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    private function isValidTransactionHash(string $txHash): bool
    {
        return preg_match('/^[0-9a-f]{64}$/iD', $txHash) === 1;
    }

    private function isIncomingToAddress(array $transfer, string $normalizedAddress): bool
    {
        $to = $transfer['to'] ?? null;

        if (!is_string($to)) {
            return false;
        }

        return $this->normalizeAddress($to) === $normalizedAddress;
    }

    private function isCorrectContract(array $transfer): bool
    {
        $tokenInfo = $transfer['token_info'] ?? null;

        if (!is_array($tokenInfo) || !isset($tokenInfo['address'])) {
            return false;
        }

        return $tokenInfo['address'] === $this->usdtContractAddress;
    }

    private function parseAmountUnits(array $transfer): ?int
    {
        $raw = $transfer['value'] ?? null;

        if (!is_string($raw) && !is_int($raw)) {
            return null;
        }

        $raw = (string) $raw;

        if (!ctype_digit($raw)) {
            return null;
        }

        return (int) $raw;
    }

    private function calculateConfirmations(int $txBlockHeight, int $currentBlock): int
    {
        if ($txBlockHeight <= 0) {
            return 0;
        }

        return max(0, $currentBlock - $txBlockHeight + 1);
    }

    private function normalizeAddress(string $address): string
    {
        return trim($address);
    }

    private function usdtToUnits(float $usdt): int
    {
        return (int) round($usdt * self::USDT_UNITS_PER_TOKEN);
    }

    private function unitsToUsdt(int $units): float
    {
        return $units / self::USDT_UNITS_PER_TOKEN;
    }
}
