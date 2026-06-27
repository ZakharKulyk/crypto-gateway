<?php

declare(strict_types=1);

namespace Tests\Feature\Wallets;

use App\Modules\Wallets\Application\Services\WalletService;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_address_of_active_wallet(): void
    {
        $wallet = Wallet::factory()->bitcoin()->create(['is_active' => true]);

        $service = app(WalletService::class);

        $this->assertSame($wallet->address, $service->getAddressByCurrency('BTC'));
        $this->assertSame((string) $wallet->id, $service->getWalletIdByCurrency('BTC'));
    }

    public function test_ignores_inactive_wallet_for_address_lookup(): void
    {
        Wallet::factory()->bitcoin()->inactive()->create();

        $service = app(WalletService::class);

        $this->expectException(WalletNotFoundException::class);

        $service->getAddressByCurrency('BTC');
    }

    public function test_prefers_active_wallet_when_an_inactive_one_also_exists(): void
    {
        Wallet::factory()->bitcoin()->inactive()->create();
        $activeWallet = Wallet::factory()->bitcoin()->create(['is_active' => true]);

        $service = app(WalletService::class);

        $this->assertSame($activeWallet->address, $service->getAddressByCurrency('BTC'));
    }

    public function test_throws_when_no_wallet_exists_for_currency(): void
    {
        $service = app(WalletService::class);

        $this->expectException(WalletNotFoundException::class);

        $service->getAddressByCurrency('ETH');
    }
}
