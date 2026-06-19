<?php

declare(strict_types=1);


namespace Tests\Feature\Invoices\Jobs;

use App\Modules\Invoices\Application\Jobs\CheckInvoicePaymentJob;
use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumBlockchainStrategy;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Database\Factories\MerchantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class CheckInvoicePaymentJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_transitions_invoice_to_settled_when_confirmations_are_enough(): void
    {
        Event::fake([BlockchainPaymentDetected::class]);

        $merchant = Merchant::factory()->create();


        $invoice = Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 300.00,
            'amount_crypto' => '0.10000000',
            'currency' => 'ETH',
            'rate_at_creation' => 0.00059,
            'wallet_address' => '0xGatewayEthAddress',
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $strategyMock = Mockery::mock(EthereumBlockchainStrategy::class);
        $strategyMock->shouldReceive('fetchIncomingPayments')
            ->once()
            ->andReturn([
                [
                    'tx_hash' => '0xSuccessTxHash',
                    'from_address' => '0xClientAddress',
                    'to_address' => '0xGatewayEthAddress',
                    'amount_received' => 0.10000000,
                    'confirmations' => 12, // exactly enough confirmations to settle the invoice for eth
                ]
            ]);

        $factoryMock = Mockery::mock(BlockchainStrategyFactory::class);
        $factoryMock->shouldReceive('make')->with('ETH')->andReturn($strategyMock);


        $job = new CheckInvoicePaymentJob($invoice->id);
        $job->handle($factoryMock);


        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::SETTLED, $invoice->status);

        Event::assertDispatched(BlockchainPaymentDetected::class, function ($event) use ($invoice) {
            return $event->invoiceId === $invoice->id
                && $event->txHash === '0xSuccessTxHash'
                && $event->amountReceived === 0.10000000;
        });
    }

    public function test_it_expires_invoice_if_ttl_passed(): void
    {
        $merchant = Merchant::factory()->create();

        $invoice = Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 10.00,
            'amount_crypto' => '0.003',
            'rate_at_creation' => 0.00059,
            'currency' => 'ETH',
            'wallet_address' => '0xGatewayEthAddress',
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->subMinutes(1),
        ]);

        $factoryMock = Mockery::mock(BlockchainStrategyFactory::class);
        $factoryMock->shouldNotReceive('make'); // strategy should not be called since invoice is already expired

        $job = new CheckInvoicePaymentJob($invoice->id);
        $job->handle($factoryMock);

        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::EXPIRED, $invoice->status);
    }
}
