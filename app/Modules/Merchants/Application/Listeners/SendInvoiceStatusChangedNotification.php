<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Listeners;

use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use App\Modules\Merchants\Application\Notification\InvoiceStatusChangedNotification;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendInvoiceStatusChangedNotification implements ShouldQueue
{
    public function handle(InvoiceStatusChanged $event): void
    {
        $merchant = Merchant::find($event->merchantId);

        if ($merchant) {
            $merchant->notify(new InvoiceStatusChangedNotification($event));
        }
    }


}
