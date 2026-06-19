<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Console;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DispatchInvoiceScannerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_jobs_only_for_active_invoices(): void
    {

        Queue::fake();

        $merchant = Merchant::factory()->create();

         Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 100.00,
            'amount_crypto' => '0.03',
            'rate_at_creation' => 0.00059,
            'currency' => 'ETH',
            'wallet_address' => '0xAddress1',
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);


        Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 200.00,
            'amount_crypto' => '0.06',
            'currency' => 'ETH',
            'rate_at_creation' => 0.00059,
            'wallet_address' => '0xAddress2',
            'status' => InvoiceStatus::CONFIRMING,
            'expires_at' => now()->addMinutes(30),
        ]);

        Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 50.00,
            'amount_crypto' => '0.015',
            'currency' => 'ETH',
            'rate_at_creation' => 0.00059,
            'wallet_address' => '0xAddress3',
            'status' => InvoiceStatus::SETTLED,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->artisan('invoices:dispatch-scanners')
            ->expectsOutput('Jobs successfully dispatched for 2 invoices.')
            ->assertExitCode(0);

    }

}
