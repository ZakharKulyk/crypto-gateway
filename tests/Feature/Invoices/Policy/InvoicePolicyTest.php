<?php

declare(strict_types=1);


namespace Invoices\Policy;

use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Domain\Policies\InvoicePolicy;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoicePolicyTest extends TestCase
{
    use RefreshDatabase;


    private array $validPayload = [
        'amount_usd' => 100.50,
        'currency' => 'ETH',
        'order_id' => 'order_12345',
        'description' => 'Test payment for shoes',
        'redirect_url' => 'https://my-shop.com/success',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Gate::policy(Invoice::class, InvoicePolicy::class);
    }

    public function test_active_merchant_can_successfully_create_invoice(): void
    {

        $merchant = Merchant::factory()->create([
            'status' => 'active'
        ]);

        $this->mock(InvoiceService::class, function ($mock) {
            $mock->shouldReceive('createInvoice')->once();
        });

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        $response = $this->json('POST', '/api/invoices', $this->validPayload);

        $response->assertStatus(200);
    }


    public function test_pending_merchant_is_forbidden_to_create_invoice(): void
    {
        $merchant = Merchant::factory()->suspended()->create();

        $this->mock(InvoiceService::class, function ($mock) {
            $mock->shouldReceive('createInvoice')->never();
        });

        Sanctum::actingAs($merchant, ['create-invoices'], 'merchant_api');

        $response = $this->json('POST', '/api/invoices', $this->validPayload);

        $response->assertStatus(403);
    }


    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->json('POST', '/api/invoices', $this->validPayload);

        $response->assertStatus(401);
    }


    public function test_invoice_creation_fails_on_validation_errors(): void
    {
        $merchant = Merchant::factory()->create(['status' => 'active']);
        Sanctum::actingAs($merchant, ['create-invoices'], 'merchant_api');

        $invalidPayload = [
            'amount_usd' => 0.00,
            'currency' => 'XRP',
            'order_id' => '123',
        ];

        $response = $this->json('POST', '/api/invoices', $invalidPayload);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors(['amount_usd', 'currency']);
    }
}
