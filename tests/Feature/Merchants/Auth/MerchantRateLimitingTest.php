<?php

declare(strict_types=1);

namespace Tests\Feature\Merchants\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_api_enforces_rate_limiting(): void
    {
        $merchant = Merchant::factory()->active()->create();

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        for ($i = 0; $i < 60; $i++) {

            $response = $this->postJson('/api/v1/merchants/rotate');

            $this->assertNotEquals(429, $response->getStatusCode());
        }


        $finalResponse = $this->postJson('/api/v1/merchants/rotate');

        $finalResponse->assertStatus(429)
            ->assertJson([
                'message' => 'Too many requests. Rate limit exceeded (60 requests per minute).'
            ]);
    }
}
