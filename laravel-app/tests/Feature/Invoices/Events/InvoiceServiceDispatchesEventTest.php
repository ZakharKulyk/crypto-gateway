<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Events;


use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InvoiceServiceDispatchesEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_creation_dispatches_invoice_created_domain_event(): void
    {
        Event::fake([InvoiceCreated::class]);

        $merchant = Merchant::factory()->active()->create();
        $wallet = Wallet::factory()->create(['merchant_id' => $merchant->id, 'network' => 'nile', 'currency' => 'USDT', 'address' => 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf']);


        $mockedRateResult = new CurrencyRate('USDT', 1.0, 'binance', now()->toISOString());
        $this->mock(RatesProvider::class, fn($mock) => $mock->shouldReceive('getRate')->andReturn($mockedRateResult));

        $service = app(InvoiceService::class);

        $invoice = $service->createInvoice([
            'amount_usd' => 100.00,
            'currency' => 'USDT',
            'order_id' => 'order_12345',
            'description' => 'Test payment',
            'redirect_url' => 'https://shop.com',
        ], (string)$merchant->id);


        Event::assertDispatched(InvoiceCreated::class, function (InvoiceCreated $event) use ($invoice, $merchant) {
            return $event->invoiceId === (string)$invoice->id
                && $event->merchantId === (string)$merchant->id
                && $event->amountUsd === 100.00
                && $event->amountCrypto === '100.00000000'
                && $event->currency === 'USDT';
        });
    }

}
