<?php

declare(strict_types=1);

namespace Tests\Feature\Factories;

use App\Modules\Merchants\Domain\Enums\MerchantStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_factory_creates_active_merchant(): void
    {
        $merchant = Merchant::factory()->create();

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'status' => MerchantStatus::ACTIVE->value,
        ]);

        $this->assertTrue($merchant->isActive());
    }

    public function test_merchant_factory_supports_status_states(): void
    {
        $pending = Merchant::factory()->pendingVerification()->create();
        $suspended = Merchant::factory()->suspended()->create();

        $this->assertSame(MerchantStatus::PENDING_VERIFICATION, $pending->status);
        $this->assertSame(MerchantStatus::SUSPENDED, $suspended->status);
    }
}

