<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Application\Services\Implementations;

use App\Modules\Wallets\Application\Services\WalletService;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;

class WalletServiceImplementation implements WalletService
{
    public function getAddressByCurrency(string $currency): string
    {
        return Wallet::query()
            ->where('currency', $currency)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('address') ?? throw WalletNotFoundException::forCurrency($currency);
    }

    public function getWalletIdByCurrency(string $currency): string
    {
        return Wallet::query()
            ->where('currency', $currency)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id') ?? throw WalletNotFoundException::forCurrency($currency);
    }
}
