<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Enums;

enum InvoiceStatus: string
{
    case PENDING = 'pending';
    case CONFIRMING = 'confirming';
    case CONFIRMED = 'confirmed';
    case SETTLED = 'settled';
    case EXPIRED = 'expired';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Waiting for payment',
            self::CONFIRMING => 'Waiting for payment confirmation',
            self::CONFIRMED => 'Payment confirmed',
            self::SETTLED => 'Settled',
            self::EXPIRED => 'Expired',
            self::FAILED => 'Failed',
        };
    }

    /**
     * State Machine: определяет допустимые переходы
     *
     * pending → confirming, expired, failed
     * confirming → confirmed, failed
     * confirmed → settled, failed
     * settled → (terminal state)
     * expired → (terminal state)
     * failed → (terminal state)
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::CONFIRMING, self::EXPIRED, self::FAILED],
            self::CONFIRMING => [self::CONFIRMED, self::FAILED],
            self::CONFIRMED => [self::SETTLED, self::FAILED],
            self::SETTLED => [],
            self::EXPIRED => [],
            self::FAILED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), strict: true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::SETTLED, self::EXPIRED, self::FAILED], strict: true);
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isConfirming(): bool
    {
        return $this === self::CONFIRMING;
    }

    public function isConfirmed(): bool
    {
        return $this === self::CONFIRMED;
    }

    public function isSettled(): bool
    {
        return $this === self::SETTLED;
    }

    public function isFailed(): bool
    {
        return $this === self::FAILED;
    }

    public function isExpired(): bool
    {
        return $this === self::EXPIRED;
    }
}

