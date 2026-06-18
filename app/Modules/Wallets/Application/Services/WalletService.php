<?php


declare(strict_types=1);

namespace App\Modules\Wallets\Application\Services;

interface WalletService
{
    public function getAddressByCurrency(string $currency): string;

    public function getWalletIdByCurrency(string $currency): string;
}
