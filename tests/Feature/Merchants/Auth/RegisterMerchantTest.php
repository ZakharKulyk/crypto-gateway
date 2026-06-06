<?php

declare(strict_types=1);


namespace Tests\Feature\Merchants\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterMerchantTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_merchant_with_correct_response(): void
    {
        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'merchant@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id',
            'email',
            'name',
            'status',
        ]);

        // Should not return model object, just DTO data
        $this->assertDatabaseHas('merchants', [
            'email' => 'merchant@example.test',
            'name' => 'Test Merchant',
        ]);

        // Verify merchant status is pending_verification
        $merchant = Merchant::where('email', 'merchant@example.test')->first();
        $this->assertTrue($merchant->status->isPendingVerification());
    }

    public function test_register_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'not-an-email',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        Merchant::factory()->create(['email' => 'exists@example.test']);

        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'exists@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_mismatched_passwords(): void
    {
        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'merchant@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password_confirmation']);
    }

    public function test_register_response_does_not_contain_sensitive_data(): void
    {
        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'merchant@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201);

        $response->assertJsonMissing(['password']);

        $response->assertJsonMissing(['remember_token']);
    }
}


