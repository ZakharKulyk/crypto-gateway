<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Policies;


use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;


class InvoicePolicy
{

    public function view(Merchant $merchant, Invoice $invoice): bool
    {

        return $merchant->id === $invoice->merchant_id;
    }

    public function create(Merchant $merchant): bool
    {
        return $merchant->isActive();
    }
}
