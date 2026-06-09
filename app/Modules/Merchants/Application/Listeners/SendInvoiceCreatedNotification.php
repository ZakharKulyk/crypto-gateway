<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Listeners;

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Merchants\Application\Notification\InvoiceCreatedNotification;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendInvoiceCreatedNotification implements ShouldQueue
{
    public function handle(InvoiceCreated $event): void
    {
        $merchant = Merchant::find($event->merchantId);

        if ($merchant) {
            $merchant->notify(new InvoiceCreatedNotification($event));
        }

    }
}
