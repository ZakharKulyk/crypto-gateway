<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BlockchainPaymentDetected
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $invoiceId,
        public string $txHash,
        public string $fromAddress,
        public string $toAddress,
        public float  $amountReceived,
        public int    $confirmations,
        public string $currency,
        public int    $requiredConfirmations,
        public ?string $eventIndex = null,
    ) {
    }
}
