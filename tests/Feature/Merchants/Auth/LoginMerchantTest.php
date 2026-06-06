<?php

declare(strict_types=1);


namespace Tests\Feature\Merchants\Auth;

use App\Modules\Merchants\Domain\Enums\MerchantStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginMerchantTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_for_active_merchant(): void
    {
        /** @var Merchant $merchant */
        $merchant = Merchant::factory()->create([
            'email' => 'active@example.test',
            'password' => bcrypt('password123'),
            'status' => MerchantStatus::ACTIVE,
        ]);

        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'active@example.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'id',
            'email',
            'name',
            'token',
        ]);

        // Verify token is not empty
        $this->assertNotEmpty($response->json('token'));

        // Verify merchant id matches
        $this->assertSame((string)$merchant->id, $response->json('id'));
    }

    public function test_login_fails_with_incorrect_credentials(): void
    {
        Merchant::factory()->create([
            'email' => 'active@example.test',
            'password' => bcrypt('password123'),
            'status' => MerchantStatus::ACTIVE,
        ]);

        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'active@example.test',
            'password' => 'wrong_password',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_login_fails_for_pending_merchant(): void
    {
        Merchant::factory()->create([
            'email' => 'pending@example.test',
            'password' => bcrypt('password123'),
            'status' => MerchantStatus::PENDING_VERIFICATION,
        ]);

        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'pending@example.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    public function test_login_fails_for_suspended_merchant(): void
    {
        Merchant::factory()->create([
            'email' => 'suspended@example.test',
            'password' => bcrypt('password123'),
            'status' => MerchantStatus::SUSPENDED,
        ]);

        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'suspended@example.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    public function test_login_fails_with_nonexistent_email(): void
    {
        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'nonexistent@example.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_login_response_does_not_contain_sensitive_data(): void
    {
        Merchant::factory()->create([
            'email' => 'active@example.test',
            'password' => bcrypt('password123'),
            'status' => MerchantStatus::ACTIVE,
        ]);

        $response = $this->postJson('/api/v1/merchants/login', [
            'email' => 'active@example.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);

        $response->assertJsonMissing(['password']);

        $response->assertJsonMissing(['remember_token']);
    }
}


