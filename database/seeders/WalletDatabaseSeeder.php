<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Database\Seeder;

class WalletDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $configuredWallets = config('gateway.wallets', []);

        foreach ($configuredWallets as $currency => $data) {
            Wallet::updateOrCreate(
                ['currency' => $currency],
                [
                    'address' => $data['address'],
                ]
            );
        }
    }
}
