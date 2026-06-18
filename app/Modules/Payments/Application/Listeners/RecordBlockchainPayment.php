<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Listeners;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Payments\Domain\Models\Payment;

class RecordBlockchainPayment
{
    public function handle(BlockchainPaymentDetected $event): void
    {
        Payment::updateOrCreate(
            ['tx_hash' => $event->txHash],
            [
                'invoice_id' => $event->invoiceId,
                'from_address' => $event->fromAddress,
                'to_address' => $event->toAddress,
                'amount_received' => $event->amountReceived,
                'network' => $event->currency . '_TESTNET',
                'confirmations' => $event->confirmations,
                'confirmations_required' => $event->currency === 'ETH' ? 12 : 1,
                'detected_at' => now(),
            ]
        );
    }
}
