<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

readonly class InvoiceCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $invoiceId,
        public string $merchantId,
        public float  $amountUsd,
        public string $amountCrypto,
        public string $currency
    ) {
    }
}
