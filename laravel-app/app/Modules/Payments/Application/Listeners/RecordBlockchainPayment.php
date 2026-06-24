<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Listeners;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Payments\Domain\Models\Payment;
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

            $existingPayment = Payment::where('tx_hash', $event->txHash)->first();
            $isConfirmedNow = $event->confirmations >= $event->requiredConfirmations;

            if ($existingPayment && $existingPayment->confirmed_at !== null) {
                $confirmedAt = $existingPayment->confirmed_at;
            } elseif ($isConfirmedNow) {
                $confirmedAt = now();
            } else {
                $confirmedAt = null;
            }

            $payment = Payment::updateOrCreate(
                ['tx_hash' => $event->txHash],
                [
                    'invoice_id' => $event->invoiceId,
                    'from_address' => $event->fromAddress,
                    'to_address' => $event->toAddress,
                    'amount_received' => $event->amountReceived,
                    'network' => $networkName,
                    'confirmations' => $event->confirmations,
                    'confirmations_required' => $event->requiredConfirmations,
                    'detected_at' => $existingPayment ? $existingPayment->detected_at : now(),
                    'confirmed_at' => $confirmedAt,
                ]
            );

            Log::info($payment->wasRecentlyCreated ? "New payment record successfully created." : "Payment record successfully updated.", [
                'payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
                'tx_hash' => $payment->tx_hash,
                'confirmations' => $payment->confirmations,
                'confirmed_at' => $payment->confirmed_at ? $payment->confirmed_at->toIso8601String() : null,
            ]);

        } catch (\Exception $e) {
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
