<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Notification;

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceCreatedNotification extends Notification implements ShouldQueue
{

    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public InvoiceCreated $event)
    {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }


    /**
     * Get the mail representation of the notification.
     *
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('New Invoice Created')
            ->greeting('Hello!')
            ->line("A new invoice has been successfully created for your account.")
            ->line("Invoice ID: {$this->event->invoiceId}")
            ->line("Amount USD: {$this->event->amountUsd}")
            ->line("Amount Crypto: {$this->event->amountCrypto} {$this->event->currency}")
            ->action('View Invoice', url('/invoices/' . $this->event->invoiceId))
            ->line('Thank you for using our crypto processing system!');
    }
}
