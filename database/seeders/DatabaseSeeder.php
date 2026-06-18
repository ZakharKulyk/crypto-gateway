<?php

namespace Database\Seeders;

use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Payments\Domain\Models\Payment;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {

        $merchant = Merchant::factory()->active()->create([
            'name' => 'WhiteBit Test Merchant',
            'email' => 'merchant@example.com',
            'company_name' => 'Test Company LLC',
        ]);


        $btcWallet = Wallet::factory()->bitcoin()->create([
            'merchant_id' => null,
            'address' => 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh',
        ]);

        $ethWallet = Wallet::factory()->ethereum()->create([
            'merchant_id' => null,
            'address' => '0x60c858d4F2A2C8720434cBe429C8ff43B6E56F4F',
        ]);

        $usdtWallet = Wallet::factory()->usdt()->create([
            'merchant_id' => null,
            'address' => '0x742d35Cc6634C0532925a3b844Bc9e7595f42f0E',
        ]);


        $pendingInvoice = Invoice::factory()
            ->pending()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $ethWallet->id,
                'wallet_address' => $ethWallet->address,
                'currency' => 'ETH',
            ]);


        $confirmingInvoice = Invoice::factory()
            ->confirming()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $btcWallet->id,
                'wallet_address' => $btcWallet->address,
                'currency' => 'BTC',
            ]);


        Payment::factory()
            ->forInvoice($confirmingInvoice)
            ->partiallyConfirmed()
            ->create([
                'network' => 'bitcoin',
                'to_address' => $btcWallet->address,
            ]);

        $confirmedInvoice = Invoice::factory()
            ->confirmed()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $usdtWallet->id,
                'wallet_address' => $usdtWallet->address,
                'currency' => 'USDT',
            ]);


        Payment::factory()
            ->forInvoice($confirmedInvoice)
            ->confirmed()
            ->create([
                'network' => 'tron',
                'to_address' => $usdtWallet->address,
            ]);


        $settledInvoice = Invoice::factory()
            ->settled()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $ethWallet->id,
                'wallet_address' => $ethWallet->address,
                'currency' => 'ETH',
            ]);


        Payment::factory()
            ->forInvoice($settledInvoice)
            ->confirmed()
            ->create([
                'network' => 'ethereum',
                'to_address' => $ethWallet->address,
            ]);


        $expiredInvoice = Invoice::factory()
            ->expired()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $btcWallet->id,
                'wallet_address' => $btcWallet->address,
                'currency' => 'BTC',
            ]);


        $failedInvoice = Invoice::factory()
            ->failed()
            ->forMerchant($merchant)
            ->create([
                'wallet_id' => $usdtWallet->id,
                'wallet_address' => $usdtWallet->address,
                'currency' => 'USDT',
            ]);
    }
}


