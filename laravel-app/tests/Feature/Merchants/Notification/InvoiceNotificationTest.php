<?php

declare(strict_types=1);

namespace Tests\Feature\Merchants\Notification;

use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use App\Modules\Merchants\Application\Listeners\SendInvoiceStatusChangedNotification;
use App\Modules\Merchants\Application\Notification\InvoiceStatusChangedNotification;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvoiceNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_notification_to_merchant_when_invoice_status_changes(): void
    {
        Notification::fake();

        $merchant = Merchant::factory()->create([
            'email' => 'merchant@example.com'
        ]);

        $event = new InvoiceStatusChanged(
            invoiceId: '019edff2-e5c1-7117-9cbb-a0389441ccf7',
            oldStatus: 'pending',
            newStatus: 'settled',
            currency: 'ETH',
            amountUsd: 100.00,
            amountCrypto: '0.03125',
            txHash: '0x2fa5e6decda63aecae5acf39361c27a5dfbca1645b0994889a8e526541f8579c',
            merchantId: (string)$merchant->id
        );

        $listener = new SendInvoiceStatusChangedNotification();
        $listener->handle($event);

        Notification::assertSentTo(
            [$merchant],
            InvoiceStatusChangedNotification::class,
            function ($notification, $channels) use ($event) {
                return in_array('mail', $channels) && $notification->event->invoiceId === $event->invoiceId;
            }
        );
    }

    public function test_mail_content_contains_correct_data(): void
    {
        $merchant = Merchant::factory()->make([
            'email' => 'merchant@example.com'
        ]);

        $event = new InvoiceStatusChanged(
            invoiceId: 'TEST-INV-123',
            oldStatus: 'confirming',
            newStatus: 'settled',
            currency: 'ETH',
            amountUsd: 50.50,
            amountCrypto: '0.015625',
            txHash: '0x03ef4f925d0c4332b7341f0a6ba9ca957799e2195022847e8e4431a0ecd2d7a9',
            merchantId: 'merchant-uuid'
        );

        $notification = new InvoiceStatusChangedNotification($event);
        $mailMessage = $notification->toMail($merchant);


        $this->assertEquals("Invoice successfully settled", $mailMessage->subject);


        $this->assertContains("The status of invoice #TEST-INV-123 has been changed to SETTLED.", $mailMessage->introLines);
        $this->assertContains("- Amount due: 50.5 USD", $mailMessage->introLines);
        $this->assertContains("- Cryptocurrency: 0.015625 ETH", $mailMessage->introLines);
        $this->assertContains("- Transaction hash (TxID): 0x03ef4f925d0c4332b7341f0a6ba9ca957799e2195022847e8e4431a0ecd2d7a9", $mailMessage->introLines);


        $this->assertEquals("View Transaction in Explorer", $mailMessage->actionText);
        $this->assertEquals("https://sepolia.etherscan.io/tx/0x03ef4f925d0c4332b7341f0a6ba9ca957799e2195022847e8e4431a0ecd2d7a9", $mailMessage->actionUrl);

    }
}
