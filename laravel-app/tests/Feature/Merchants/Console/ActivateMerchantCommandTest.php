<?php

declare(strict_types=1);

namespace Tests\Feature\Merchants\Console;

use App\Modules\Merchants\Domain\Enums\MerchantStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivateMerchantCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_activates_pending_merchant(): void
    {
        $merchant = Merchant::factory()->create([
            'email' => 'pending@example.test',
            'status' => MerchantStatus::PENDING_VERIFICATION,
        ]);

        $this->artisan('merchants:activate', ['email' => 'pending@example.test'])
            ->expectsOutput('Merchant pending@example.test has been activated.')
            ->assertSuccessful();

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'status' => MerchantStatus::ACTIVE->value,
        ]);
    }

    public function test_command_fails_for_nonexistent_email(): void
    {
        $this->artisan('merchants:activate', ['email' => 'nobody@example.test'])
            ->expectsOutput('No merchant found with email: nobody@example.test')
            ->assertFailed();
    }

    public function test_command_is_a_no_op_for_already_active_merchant(): void
    {
        $merchant = Merchant::factory()->create([
            'email' => 'active@example.test',
            'status' => MerchantStatus::ACTIVE,
        ]);

        $this->artisan('merchants:activate', ['email' => 'active@example.test'])
            ->expectsOutput('Merchant active@example.test is already active.')
            ->assertSuccessful();

        $this->assertDatabaseHas('merchants', [
            'id' => $merchant->id,
            'status' => MerchantStatus::ACTIVE->value,
        ]);
    }

    public function test_full_registration_to_login_flow_works_after_activation(): void
    {
        $response = $this->postJson('/api/v1/merchants/register', [
            'name' => 'Test Merchant',
            'email' => 'newmerchant@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201);

        $this->artisan('merchants:activate', ['email' => 'newmerchant@example.test'])
            ->assertSuccessful();

        $loginResponse = $this->postJson('/api/v1/merchants/login', [
            'email' => 'newmerchant@example.test',
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200);
        $this->assertNotEmpty($loginResponse->json('token'));
    }
}
