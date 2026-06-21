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
        ]);

        try {
            $networkName = match (strtoupper($event->currency)) {
                'ETH' => 'ethereum',
                'BTC' => 'bitcoin',
                'TRX', 'USDT' => 'tron',
                default => strtolower($event->currency),
            };

            $payment = Payment::updateOrCreate(
                ['tx_hash' => $event->txHash],
                [
                    'invoice_id' => $event->invoiceId,
                    'from_address' => $event->fromAddress,
                    'to_address' => $event->toAddress,
                    'amount_received' => $event->amountReceived,
                    'network' => $networkName,
                    'confirmations' => $event->confirmations,
                    'confirmations_required' => $event->currency === 'ETH' ? 12 : 1,
                    'detected_at' => now(),
                ]
            );
            Log::info($payment->wasRecentlyCreated ? "New payment record successfully created." : "Payment record successfully updated.", [
                'payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
                'tx_hash' => $payment->tx_hash,
                'confirmations' => $payment->confirmations,
            ]);


        } catch (\Exception $e) {

            Log::critical("CRITICAL: Failed to record blockchain payment in database.", [
                'invoice_id' => $event->invoiceId,
                'tx_hash' => $event->txHash,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;

        }

    }
}
