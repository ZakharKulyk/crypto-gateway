<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Jobs;

use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Domain\Exceptions\TransferOwnershipConflict;
use App\Modules\Wallets\Domain\DepositNetwork;
use Illuminate\Support\Facades\Log;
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
            $this->publishStatusChange($invoice, InvoiceStatus::PENDING, null);

            return;
        }

        if ($invoice->wallet_id && $invoice->wallet?->network !== DepositNetwork::forCurrency($invoice->currency)) {
            return;
        }

        $strategy = $strategyFactory->make($invoice->currency);
        $incomingPayments = $strategy->fetchIncomingPayments($invoice);

        $requiredConfirmations = $this->requiredConfirmations($invoice);

        foreach ($incomingPayments as $paymentData) {
            try {
                event(new BlockchainPaymentDetected(
                    invoiceId: $invoice->id,
                    txHash: $paymentData['tx_hash'],
                    fromAddress: $paymentData['from_address'],
                    toAddress: $paymentData['to_address'],
                    amountReceived: $paymentData['amount_received'],
                    confirmations: $paymentData['confirmations'],
                    currency: $invoice->currency,
                    requiredConfirmations: $requiredConfirmations,
                    eventIndex: $paymentData['event_index'] ?? null,
                ));
            } catch (TransferOwnershipConflict $conflict) {
                Log::warning($conflict->getMessage(), ['invoice_id' => $invoice->id, 'tx_hash' => $paymentData['tx_hash']]);
                continue;
            }

            if ($invoice->status === InvoiceStatus::PENDING) {
                $invoice->transitionTo(InvoiceStatus::CONFIRMING);
                $this->publishStatusChange($invoice, InvoiceStatus::PENDING, $paymentData['tx_hash']);
            }

            if ($paymentData['confirmations'] >= $requiredConfirmations && $invoice->status === InvoiceStatus::CONFIRMING) {
                $invoice->transitionTo(InvoiceStatus::CONFIRMED);
                $invoice->transitionTo(InvoiceStatus::SETTLED);

                $this->publishStatusChange($invoice, InvoiceStatus::CONFIRMING, $paymentData['tx_hash']);
            }
        }
    }

    private function requiredConfirmations(Invoice $invoice): int
    {
        return match (strtoupper($invoice->currency)) {
            'BTC' => (float) $invoice->amount_usd >= (float) config('gateway.networks.bitcoin.confirmations.threshold_usd')
                ? (int) config('gateway.networks.bitcoin.confirmations.large')
                : (int) config('gateway.networks.bitcoin.confirmations.small'),
            'ETH' => (int) config('gateway.networks.ethereum.confirmations'),
            'USDT' => (int) config('gateway.networks.tron.confirmations'),
            default => 1,
        };
    }

    private function publishStatusChange(Invoice $invoice, InvoiceStatus $oldStatus, ?string $txHash): void
    {
        event(new InvoiceStatusChanged(
            invoiceId: $invoice->id,
            oldStatus: $oldStatus->value,
            newStatus: $invoice->status->value,
            currency: $invoice->currency,
            amountUsd: (float) $invoice->amount_usd,
            amountCrypto: (string) $invoice->amount_crypto,
            txHash: $txHash,
            merchantId: $invoice->merchant_id,
        ));
    }
}
