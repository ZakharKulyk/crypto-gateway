<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->merchant = Merchant::factory()->create();
    }

    public function test_it_returns_paginated_invoice_history_filtered_by_status(): void
    {
        Invoice::factory()->count(25)->create([
            'merchant_id' => $this->merchant->id,
            'status' => InvoiceStatus::PENDING,
            'currency' => 'USDT'
        ]);

        Invoice::factory()->count(5)->create([
            'merchant_id' => $this->merchant->id,
            'status' => InvoiceStatus::SETTLED,
            'currency' => 'USDT'
        ]);

        $response = $this->actingAs($this->merchant)
            ->json('GET', '/api/invoices/history', [
                'status' => 'pending'
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total'])
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('total', 25);
    }

    public function test_it_exports_filtered_history_to_csv_stream(): void
    {
        Invoice::factory()->create([
            'merchant_id' => $this->merchant->id,
            'status' => InvoiceStatus::PENDING,
            'currency' => 'BTC',
        ]);

        $response = $this->actingAs($this->merchant)
            ->get('/api/invoices/history/export?currency=BTC');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="invoices_export_' . now()->format('Y_m_d_His') . '.csv"');

        $this->assertStringContainsString('BTC', $response->streamedContent());
    }
}
