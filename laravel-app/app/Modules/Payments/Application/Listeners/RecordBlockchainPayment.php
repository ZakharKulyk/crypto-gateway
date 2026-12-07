<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Listeners;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Payments\Domain\Models\Payment;
use App\Modules\Payments\Domain\Exceptions\TransferOwnershipConflict;
use App\Modules\Wallets\Domain\DepositNetwork;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class RecordBlockchainPayment
{
    public function handle(BlockchainPaymentDetected $event): void
    {
        Log::info("Blockchain payment detected. Processing database record.", [
            'invoice_id' => $event->invoiceId,
            'tx_hash' => $event->txHash,
            'currency' => $event->currency,
            'amount' => $event->amountReceived,
            'confirmations' => $event->confirmations,
        ]);

        try {
            $networkName = match (strtoupper($event->currency)) {
                'ETH' => 'ethereum',
                'BTC' => 'bitcoin',
                'TRX', 'USDT' => 'tron',
                default => strtolower($event->currency),
            };

            $transferIndex = match ($event->currency) {
                'BTC' => $event->toAddress,
                'ETH' => '0',
                'USDT' => $event->eventIndex ?? throw new TransferOwnershipConflict('Missing TRC-20 event index.'),
            };
            $confirmed = $event->confirmations >= $event->requiredConfirmations;
            $payment = Payment::firstOrCreate([
                'network' => $networkName,
                'chain' => DepositNetwork::forCurrency($event->currency),
                'tx_hash' => strtolower($event->txHash),
                'transfer_index' => $transferIndex,
            ], [
                'invoice_id' => $event->invoiceId,
                'from_address' => $event->fromAddress,
                'to_address' => $event->toAddress,
                'amount_received' => $event->amountReceived,
                'confirmations' => $event->confirmations,
                'confirmations_required' => $event->requiredConfirmations,
                'detected_at' => now(),
                'confirmed_at' => $confirmed ? now() : null,
            ]);

            if ($payment->invoice_id !== $event->invoiceId) {
                throw new TransferOwnershipConflict("Transfer already belongs to invoice {$payment->invoice_id}.");
            }

            if (!$payment->wasRecentlyCreated) {
                $payment->update([
                    'confirmations' => $event->confirmations,
                    'confirmed_at' => $payment->confirmed_at ?? ($confirmed ? now() : null),
                ]);
            }

            Log::info($payment->wasRecentlyCreated ? "New payment record successfully created." : "Payment record successfully updated.", [
                'payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
                'tx_hash' => $payment->tx_hash,
                'confirmations' => $payment->confirmations,
                'confirmed_at' => $payment->confirmed_at ? $payment->confirmed_at->toIso8601String() : null,
            ]);

        } catch (QueryException $e) {
            Log::critical("CRITICAL: Failed to record blockchain payment in database.", [
                'invoice_id' => $event->invoiceId,
                'tx_hash' => $event->txHash,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }
}
