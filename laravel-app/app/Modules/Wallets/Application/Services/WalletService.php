<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Application\Services;

use App\Modules\Wallets\Domain\Models\Wallet;

interface WalletService
{
    public function reserve(string $merchantId, string $currency): Wallet;
}
