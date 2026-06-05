<?php

declare(strict_types=1);

namespace Tests\Feature\Factories;

use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_factory_creates_wallet(): void
    {
        $wallet = Wallet::factory()->create();

        $this->assertDatabaseHas('wallets', [
            'id' => $wallet->id,
            'currency' => $wallet->currency,
            'is_active' => 1,
        ]);
    }

    public function test_wallet_factory_state_methods_work(): void
    {
        $btc = Wallet::factory()->bitcoin()->create();
        $eth = Wallet::factory()->ethereum()->create();
        $usdt = Wallet::factory()->usdt()->create();
        $inactive = Wallet::factory()->inactive()->create();

        $this->assertSame('BTC', $btc->currency);
        $this->assertSame('ETH', $eth->currency);
        $this->assertSame('USDT', $usdt->currency);
        $this->assertFalse($inactive->is_active);
    }
}

