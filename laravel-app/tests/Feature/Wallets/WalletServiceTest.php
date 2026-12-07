<?php

declare(strict_types=1);

namespace Tests\Feature\Wallets;

use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Wallets\Application\Services\WalletService;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_invoice_transaction_releases_the_address(): void
    {
        $merchant = Merchant::factory()->create();
        $wallet = Wallet::factory()->ethereum()->create(['network' => 'sepolia', 'merchant_id' => $merchant->id]);
        DB::beginTransaction();
        try {
            app(WalletService::class)->reserve($merchant->id, 'ETH');
        } finally {
            DB::rollBack();
        }
        $this->assertNull($wallet->refresh()->reserved_at);
        $this->assertSame($wallet->id, DB::transaction(fn () => app(WalletService::class)->reserve($merchant->id, 'ETH'))->id);
    }

    public function test_only_unused_active_addresses_from_the_merchants_configured_network_are_reserved(): void
    {
        $merchant = Merchant::factory()->create();
        $pool = ['merchant_id' => $merchant->id, 'currency' => 'BTC', 'network' => 'testnet4'];
        foreach ([['merchant_id' => null], ['network' => 'mainnet'], ['is_active' => false]] as $override) {
            Wallet::factory()->create(array_merge($pool, $override));
        }
        $available = Wallet::factory()->create($pool);
        $service = app(WalletService::class);
        $this->assertSame($available->id, DB::transaction(fn () => $service->reserve($merchant->id, 'BTC'))->id);
        $this->expectException(WalletNotFoundException::class);
        DB::transaction(fn () => $service->reserve($merchant->id, 'BTC'));
    }
}
