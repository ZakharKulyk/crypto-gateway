<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Domain\Exceptions;

use Exception;

class WalletNotFoundException extends Exception
{
    public static function forCurrency(string $currency): self
    {
        return new self("No unused {$currency} receiving address is available in this merchant's pool.");
    }
}
