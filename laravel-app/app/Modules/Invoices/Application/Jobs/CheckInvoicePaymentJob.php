<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Jobs;

use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckInvoicePaymentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private string $invoiceId)
    {
    }

    public function handle(BlockchainStrategyFactory $strategyFactory): void
    {
        $invoice = Invoice::find($this->invoiceId);

        if (!$invoice || $invoice->status->isTerminal()) {
            return;
        }

        if ($invoice->expires_at->isPast() && $invoice->status === InvoiceStatus::PENDING) {
            $oldStatus = $invoice->status->value;
            $invoice->transitionTo(InvoiceStatus::EXPIRED);

            event(new InvoiceStatusChanged(
                invoiceId: (string)$invoice->id,
                oldStatus: $oldStatus,
                newStatus: InvoiceStatus::EXPIRED->value,
                currency: $invoice->currency,
                amountUsd: (float)$invoice->amount_usd,
                amountCrypto: (string)$invoice->amount_crypto,
                txHash: null,
                merchantId: $invoice->merchant_id,
            ));

            return;
        }

        $strategy = $strategyFactory->make($invoice->currency);
        $incomingPayments = $strategy->fetchIncomingPayments($invoice);

        $requiredConfirmations = match (strtoupper($invoice->currency)) {
            'ETH' => (int)config('services.confirmations.ETH', 12),
            'BTC' => (float)$invoice->amount_usd >= (float)config('services.confirmations.BTC_threshold_usd', 100)
                ? (int)config('services.confirmations.BTC_large', 3)
                : (int)config('services.confirmations.BTC_small', 1),
            default => 1,
            'USDT' => (int)config('services.confirmations.USDT', 19),
        };

        foreach ($incomingPayments as $paymentData) {
            event(new BlockchainPaymentDetected(
                invoiceId: $invoice->id,
                txHash: $paymentData['tx_hash'],
                fromAddress: $paymentData['from_address'],
                toAddress: $paymentData['to_address'],
                amountReceived: $paymentData['amount_received'],
                confirmations: $paymentData['confirmations'],
                currency: $invoice->currency,
                requiredConfirmations: $requiredConfirmations,
            ));

            if ($invoice->status === InvoiceStatus::PENDING) {
                $oldStatus = $invoice->status->value;
                $invoice->transitionTo(InvoiceStatus::CONFIRMING);

                $invoice->status = InvoiceStatus::CONFIRMING;

                event(new InvoiceStatusChanged(
                    invoiceId: (string)$invoice->id,
                    oldStatus: $oldStatus,
                    newStatus: InvoiceStatus::CONFIRMING->value,
                    currency: $invoice->currency,
                    amountUsd: (float)$invoice->amount_usd,
                    amountCrypto: (string)$invoice->amount_crypto,
                    txHash: $paymentData['tx_hash'],
                    merchantId: $invoice->merchant_id,
                ));
            }
            if ($paymentData['confirmations'] >= $requiredConfirmations && $invoice->status === InvoiceStatus::CONFIRMING) {
                $oldStatus = $invoice->status->value;

                $invoice->transitionTo(InvoiceStatus::CONFIRMED);
                $invoice->transitionTo(InvoiceStatus::SETTLED);

                $invoice->status = InvoiceStatus::SETTLED;

                event(new InvoiceStatusChanged(
                    invoiceId: (string)$invoice->id,
                    oldStatus: $oldStatus,
                    newStatus: InvoiceStatus::SETTLED->value,
                    currency: $invoice->currency,
                    amountUsd: (float)$invoice->amount_usd,
                    amountCrypto: (string)$invoice->amount_crypto,
                    txHash: $paymentData['tx_hash'],
                    merchantId: $invoice->merchant_id,
                ));
            }
        }
    }
}
