<?php

declare(strict_types=1);

namespace Tests\Feature\Merchants\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;


class MerchantKeyRotationTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_successfully_rotate_keys(): void
    {

        $merchant = Merchant::factory()->active()->create([
            'webhook_secret' => 'whsec_old_secret_12345'
        ]);


        $oldToken = $merchant->createToken('api-token')->plainTextToken;

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');


        $response = $this->postJson('/api/v1/merchants/rotate');


        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'webhook_secret'
            ]);


        $merchant->refresh();


        $this->assertNotEquals('whsec_old_secret_12345', $merchant->webhook_secret);

        $this->assertCount(1, $merchant->tokens);
    }
}
