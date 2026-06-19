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
        Log::info("=== Listener RecordBlockchainPayment СРАБОТАЛ ===", [
            'tx_hash' => $event->txHash,
            'invoice_id' => $event->invoiceId
        ]);
        ;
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
            Log::info("=== Платеж успешно создан/обновлен с ID: {$payment->id} ===");

        } catch (\Exception $e) {
            Log::error("=== ОШИБКА СОХРАНЕНИЯ ПЛАТЕЖА ===", [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            ;
        }

    }
}
