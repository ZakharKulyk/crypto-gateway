<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Notification;

use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public InvoiceStatusChanged $event)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = strtoupper($this->event->newStatus);


        $subject = match ($status) {
            'CONFIRMING' => "Payment detected and confirming by network",
            'SETTLED'    => "Invoice successfully settled",
            'EXPIRED'    => "Invoice has expired",
            default      => "Invoice status changed #" . $this->event->invoiceId,
        };

        $mailMessage = (new MailMessage())
            ->subject($subject)
            ->greeting("Hello!")
            ->line("The status of invoice #" . $this->event->invoiceId . " has been changed to " . $status . ".");

        $mailMessage->line("Payment details:")
            ->line("- Amount due: " . $this->event->amountUsd . " USD")
            ->line("- Cryptocurrency: " . $this->event->amountCrypto . " " . $this->event->currency);

        if ($this->event->txHash) {
            $mailMessage->line("- Transaction hash (TxID): " . $this->event->txHash);

            $explorerUrl = match (strtoupper($this->event->currency)) {
                'ETH'   => "https://sepolia.etherscan.io/tx/" . $this->event->txHash,
                'BTC'   => "https://www.blockchain.com/explorer/transactions/btc/" . $this->event->txHash,
                'TRX', 'USDT' => "https://tronscan.org/#/transaction/" . $this->event->txHash,
                default => null
            };

            if ($explorerUrl) {
                $mailMessage->action('View Transaction in Explorer', $explorerUrl);
            }
        }

        $mailMessage->line("Previous invoice status was: " . $this->event->oldStatus . ".");
        $mailMessage->line("Thank you for using our service.");

        return $mailMessage;
    }
}
