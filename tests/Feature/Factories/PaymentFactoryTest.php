<?php

declare(strict_types=1);

namespace Tests\Feature\Factories;

use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Domain\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_factory_creates_payment_for_invoice(): void
    {
        $payment = Payment::factory()->create();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'tx_hash' => $payment->tx_hash,
        ]);

        $this->assertNotNull($payment->invoice_id);
    }

    public function test_payment_factory_states_work(): void
    {
        $invoice = Invoice::factory()->create();

        $confirmed = Payment::factory()->forInvoice($invoice)->confirmed()->create();
        $partial = Payment::factory()->forInvoice($invoice)->partiallyConfirmed()->create();

        $this->assertTrue($confirmed->isConfirmed());
        $this->assertFalse($partial->isConfirmed());
        $this->assertLessThanOrEqual(100.0, $confirmed->getConfirmationProgress());
    }
}

