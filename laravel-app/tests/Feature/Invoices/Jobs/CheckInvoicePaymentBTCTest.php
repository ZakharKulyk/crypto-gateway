<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Jobs;

use App\Modules\Invoices\Application\Jobs\CheckInvoicePaymentJob;
use App\Modules\Invoices\Application\Services\Blockchain\BitcoinBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class CheckInvoicePaymentBTCTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('gateway.networks.bitcoin.confirmations.small', 1);
        Config::set('gateway.networks.bitcoin.confirmations.large', 3);
        Config::set('gateway.networks.bitcoin.confirmations.threshold_usd', 100.0);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_transitions_small_bitcoin_invoice_to_settled_with_one_confirmation(): void
    {
        Event::fake([BlockchainPaymentDetected::class]);
        $merchant = Merchant::factory()->create();

        $invoice = Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 20.00,
            'amount_crypto' => '0.00030000',
            'currency' => 'BTC',
            'rate_at_creation' => 65000.00,
            'wallet_address' => 'tb1q_static_receiver',
            'status' => InvoiceStatus::CONFIRMING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $strategyMock = Mockery::mock(BitcoinBlockchainStrategy::class);
        $strategyMock->shouldReceive('fetchIncomingPayments')
            ->once()
            ->andReturn([
                [
                    'tx_hash' => 'btc_tx_small_sum',
                    'from_address' => 'bitcoin_network_vin',
                    'to_address' => 'tb1q_static_receiver',
                    'amount_received' => 0.00030000,
                    'confirmations' => 1,
                ]
            ]);

        $factoryMock = Mockery::mock(BlockchainStrategyFactory::class);
        $factoryMock->shouldReceive('make')->with('BTC')->andReturn($strategyMock);

        $job = new CheckInvoicePaymentJob($invoice->id);
        $job->handle($factoryMock);

        $invoice->refresh();
        $this->assertEquals(InvoiceStatus::SETTLED, $invoice->status);
    }

    public function test_does_not_settle_large_bitcoin_invoice_with_only_one_confirmation(): void
    {
        Event::fake([BlockchainPaymentDetected::class]);
        $merchant = Merchant::factory()->create();

        $invoice = Invoice::create([
            'merchant_id' => $merchant->id,
            'amount_usd' => 500.00,
            'amount_crypto' => '0.00750000',
            'currency' => 'BTC',
            'rate_at_creation' => 65000.00,
            'wallet_address' => 'tb1q_static_receiver',
            'status' => InvoiceStatus::CONFIRMING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $strategyMock = Mockery::mock(BitcoinBlockchainStrategy::class);
        $strategyMock->shouldReceive('fetchIncomingPayments')
            ->once()
            ->andReturn([
                [
                    'tx_hash' => 'btc_tx_large_sum',
                    'from_address' => 'bitcoin_network_vin',
                    'to_address' => 'tb1q_static_receiver',
                    'amount_received' => 0.00750000,
                    'confirmations' => 1,
                ]
            ]);

        $factoryMock = Mockery::mock(BlockchainStrategyFactory::class);
        $factoryMock->shouldReceive('make')->with('BTC')->andReturn($strategyMock);

        $job = new CheckInvoicePaymentJob($invoice->id);
        $job->handle($factoryMock);

        $invoice->refresh();

        $this->assertEquals(InvoiceStatus::CONFIRMING, $invoice->status);
    }
}
