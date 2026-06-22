<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;

readonly class InvoiceStatusChanged
{
    use Dispatchable;

    public function __construct(
        public string  $invoiceId,
        public string  $oldStatus,
        public string  $newStatus,
        public string  $currency,
        public float   $amountUsd,
        public string  $amountCrypto,
        public ?string $txHash,
        public string  $merchantId,
    ) {
    }

}
