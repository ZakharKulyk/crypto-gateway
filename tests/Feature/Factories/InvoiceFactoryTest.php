<?php

declare(strict_types=1);

namespace Tests\Feature\Factories;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_factory_creates_pending_invoice_by_default(): void
    {
        $invoice = Invoice::factory()->create();

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => InvoiceStatus::PENDING->value,
        ]);

        $this->assertTrue($invoice->status->isPending());
    }

    public function test_invoice_factory_supports_states_and_scopes(): void
    {
        $merchant = Merchant::factory()->create();

        $pending = Invoice::factory()->forMerchant($merchant)->pending()->create();
        $confirmed = Invoice::factory()->forMerchant($merchant)->confirmed()->create();
        $expired = Invoice::factory()->forMerchant($merchant)->expired()->create();

        $this->assertSame(InvoiceStatus::PENDING, $pending->status);
        $this->assertSame(InvoiceStatus::CONFIRMED, $confirmed->status);
        $this->assertSame(InvoiceStatus::EXPIRED, $expired->status);

        $this->assertCount(1, Invoice::query()->forMerchant($merchant)->pending()->get());
        $this->assertCount(1, Invoice::query()->forMerchant($merchant)->confirmed()->get());
        $this->assertCount(1, Invoice::query()->forMerchant($merchant)->expired()->get());
    }

    public function test_invoice_transition_to_works_for_allowed_transitions(): void
    {
        $invoice = Invoice::factory()->pending()->create();

        $this->assertTrue($invoice->transitionTo(InvoiceStatus::CONFIRMING));
        $this->assertSame(InvoiceStatus::CONFIRMING, $invoice->fresh()->status);
    }
}

