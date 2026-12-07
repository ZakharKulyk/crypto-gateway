<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Application\Services\Implementations;

use App\Modules\Wallets\Application\Services\WalletService;
use App\Modules\Wallets\Domain\DepositNetwork;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;

class WalletServiceImplementation implements WalletService
{
    public function reserve(string $merchantId, string $currency): Wallet
    {
        $wallet = Wallet::query()
            ->where('merchant_id', $merchantId)
            ->where('currency', $currency)
            ->where('network', DepositNetwork::forCurrency($currency))
            ->where('is_active', true)
            ->whereNull('reserved_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->first() ?? throw WalletNotFoundException::forCurrency($currency);

        $wallet->reserved_at = now();
        $wallet->save();

        return $wallet;
    }
}
