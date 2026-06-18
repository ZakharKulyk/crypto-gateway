<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Domain\Exceptions;

use Exception;

class WalletNotFoundException extends Exception
{
    public static function forCurrency(string $currency): self
    {
        return new self("Wallet for currency [{$currency}] is not configured or found.");
    }
}
