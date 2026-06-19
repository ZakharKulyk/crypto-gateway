<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Jobs;

use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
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
            $invoice->transitionTo(InvoiceStatus::EXPIRED);
            return;
        }

        $strategy = $strategyFactory->make($invoice->currency);
        $incomingPayments = $strategy->fetchIncomingPayments($invoice);

        foreach ($incomingPayments as $paymentData) {
            event(new BlockchainPaymentDetected(
                invoiceId: $invoice->id,
                txHash: $paymentData['tx_hash'],
                fromAddress: $paymentData['from_address'],
                toAddress: $paymentData['to_address'],
                amountReceived: $paymentData['amount_received'],
                confirmations: $paymentData['confirmations'],
                currency: $invoice->currency
            ));

            if ($invoice->status === InvoiceStatus::PENDING) {
                $invoice->transitionTo(InvoiceStatus::CONFIRMING);
            }

            if ($paymentData['confirmations'] >= 12 && $invoice->status === InvoiceStatus::CONFIRMING) {
                $invoice->transitionTo(InvoiceStatus::CONFIRMED);
                $invoice->transitionTo(InvoiceStatus::SETTLED);
            }
        }
    }
}
