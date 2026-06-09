<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Console;


use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireInvoiceCommandTest extends TestCase
{
    use RefreshDatabase;


    public function test_command_expires_overdue_invoices_successfully(): void
    {
        $overdueInvoice = Invoice::factory()->create([
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);


        $activeInvoice = Invoice::factory()->create([
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->addMinutes(15),
        ]);


        $this->artisan('invoices:expire')
            ->expectsOutput('Successfully expired 1 invoices.')
            ->assertSuccessful();


        $this->assertDatabaseHas('invoices', [
            'id' => $overdueInvoice->id,
            'status' => InvoiceStatus::EXPIRED->value,
        ]);


        $this->assertDatabaseHas('invoices', [
            'id' => $activeInvoice->id,
            'status' => InvoiceStatus::PENDING->value,
        ]);
    }

}
