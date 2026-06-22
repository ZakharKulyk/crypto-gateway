<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Listeners;

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Merchants\Application\Listeners\SendInvoiceCreatedNotification;
use App\Modules\Merchants\Application\Notification\InvoiceCreatedNotification;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendInvoiceCreatedNotificationTest extends TestCase
{

    use RefreshDatabase;

    public function test_listener_sends_notification_to_merchant_when_event_is_received(): void
    {

        Notification::fake();


        $merchant = Merchant::factory()->active()->create();

        $event = new InvoiceCreated(
            invoiceId: 'fake-invoice-uuid',
            merchantId: (string)$merchant->id,
            amountUsd: 250.50,
            amountCrypto: '0.00550000',
            currency: 'BTC'
        );

        $listener = new SendInvoiceCreatedNotification();
        $listener->handle($event);

        Notification::assertSentTo(
            $merchant,
            InvoiceCreatedNotification::class,
            function (InvoiceCreatedNotification $notification) use ($event) {
                return $notification->event->invoiceId === $event->invoiceId
                    && $notification->event->amountCrypto === '0.00550000'
                    && $notification->event->currency === 'BTC';
            }
        );
    }
}
