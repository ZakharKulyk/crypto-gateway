<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Domain\Enums;

enum MerchantStatus: string
{
    case PENDING_VERIFICATION = 'pending_verification';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_VERIFICATION => 'Waiting for verification',
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Suspended',
        };
    }

    public function isSuspended(): bool
    {
        return $this === self::SUSPENDED;
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isPendingVerification(): bool
    {
        return $this === self::PENDING_VERIFICATION;
    }
}

