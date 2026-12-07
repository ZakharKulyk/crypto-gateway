<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices;

use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Payments\Application\Listeners\RecordBlockchainPayment;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Application\Services\WalletService;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreateInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private array $validPayload = [
        'amount_usd' => 100.00,
        'currency' => 'USDT',
        'order_id' => 'order_12345',
        'description' => 'Test payment for shoes',
        'redirect_url' => 'https://my-shop.com/success',
    ];

    public function test_invoice_can_be_created_successfully_with_mocked_rates(): void
    {
        $merchant = Merchant::factory()->active()->create();

        $wallet = Wallet::factory()->create([
            'merchant_id' => $merchant->id,
            'currency' => 'USDT',
            'network' => 'nile',
            'address' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t'
        ]);

        $mockedRateResult = new CurrencyRate(
            currency: 'USDT',
            usdRate: 1.0,
            source: 'binance',
            updatedAt: now()->toISOString()
        );

        $this->mock(RatesProvider::class, function ($mock) use ($mockedRateResult) {
            $mock->shouldReceive('getRate')
                ->once()
                ->with('USDT')
                ->andReturn($mockedRateResult);
        });

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');


        $response = $this->json('POST', '/api/v1/invoices', $this->validPayload);


        $response->assertStatus(201);


        $this->assertDatabaseHas('invoices', [
            'merchant_id' => $merchant->id,
            'amount_usd' => 100.00,
            'amount_crypto' => 100.00,
            'currency' => 'USDT',
            'rate_at_creation' => 1.0,
            'rate_source' => 'binance',
            'wallet_address' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t',
            'wallet_id' => $wallet->id,
            'order_id' => 'order_12345',
        ]);


        $response->assertJson([
            'data' =>
                [
                    'id' => $response->json('data.id'),
                    'merchant_id' => (string)$merchant->id,
                    'amount_usd' => 100.0,
                    'amount_crypto' => 100.0,
                    'currency' => 'USDT',
                    'rate_at_creation' => 1.0,
                    'rate_source' => 'binance',
                    'wallet_address' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t',
                    'status' => 'pending',
                ],
            'payment_uri' => 'tron:TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t?amount=100.00000000&token=TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf'
        ]);
    }

    public function test_invoice_is_not_persisted_if_uri_generation_fails(): void
    {
        $merchant = Merchant::factory()->active()->create();
        $wallet = Wallet::factory()->create(['merchant_id' => $merchant->id, 'currency' => 'USDT', 'network' => 'nile']);

        $mockedRateResult = new CurrencyRate('USDT', 1.0, 'binance', now()->toISOString());
        $this->mock(RatesProvider::class, fn($mock) => $mock->shouldReceive('getRate')->andReturn($mockedRateResult));


        $this->mock(PaymentUriGeneratorService::class, function ($mock) {
            $mock->shouldReceive('generate')->andThrow(new \RuntimeException('QR Generation failed'));
        });

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        $response = $this->json('POST', '/api/v1/invoices', $this->validPayload);


        $response->assertStatus(500);


        $this->assertDatabaseEmpty('invoices');
    }

    public function test_invoice_creation_fails_if_no_wallet_configured_for_currency(): void
    {
        $merchant = Merchant::factory()->active()->create();

        $mockedRateResult = new CurrencyRate('USDT', 1.0, 'binance', now()->toISOString());
        $this->mock(RatesProvider::class, fn($mock) => $mock->shouldReceive('getRate')->andReturn($mockedRateResult));

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        $response = $this->json('POST', '/api/v1/invoices', $this->validPayload);


        $response->assertStatus(404);
    }

    public function test_invoice_creation_with_very_small_usd_amount_preserves_precision(): void
    {
        $merchant = Merchant::factory()->active()->create();
        $wallet = Wallet::factory()->create(['merchant_id' => $merchant->id, 'currency' => 'BTC', 'network' => 'testnet4', 'address' => 'bc1qtest']);


        $mockedRateResult = new CurrencyRate('BTC', 65000.00, 'binance', now()->toISOString());
        $this->mock(RatesProvider::class, fn($mock) => $mock->shouldReceive('getRate')->with('BTC')->andReturn($mockedRateResult));

        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        $payload = array_merge($this->validPayload, [
            'amount_usd' => 0.50,
            'currency' => 'BTC'
        ]);

        $response = $this->json('POST', '/api/v1/invoices', $payload);

        $response->assertStatus(201);

        $expectedCrypto = '0.00000769';

        $this->assertDatabaseHas('invoices', [
            'amount_usd' => 0.50,
            'amount_crypto' => $expectedCrypto,
            'currency' => 'BTC'
        ]);

        $response->assertJsonPath('data.amount_crypto', $expectedCrypto);
        $response->assertJsonPath('payment_uri', "bitcoin:bc1qtest?amount={$expectedCrypto}");
    }

    public function test_invoice_creation_validation_rules(): void
    {
        $merchant = Merchant::factory()->active()->create();
        Sanctum::actingAs($merchant, ['*'], 'merchant_api');

        $response = $this->json('POST', '/api/v1/invoices', array_merge($this->validPayload, ['amount_usd' => 0]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount_usd']);

        $response = $this->json('POST', '/api/v1/invoices', array_merge($this->validPayload, ['amount_usd' => -100]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount_usd']);
    }

    public function test_create_invoice_logs_correct_data_and_module_context(): void
    {

        $merchant = Merchant::factory()->create();
        $merchantId = (string)$merchant->id;

        $wallet = Wallet::factory()->create([
            'merchant_id' => $merchant->id,
            'currency' => 'ETH',
            'address' => '0xTargetWalletAddress'
        ]);


        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($message, $context) use ($merchantId) {
                return $message === 'Invoice created'
                    && $context['merchant_id'] === $merchantId
                    && $context['amount_usd'] === 100.00
                    && $context['currency'] === 'ETH'
                    && $context['wallet_address'] === '0xTargetWalletAddress';
            });


        $ratesProviderMock = $this->mock(RatesProvider::class);
        $ratesProviderMock->shouldReceive('getRate')
            ->with('ETH')
            ->andReturn(new CurrencyRate('ETH', 3500.00, 'binance', now()->toISOString()));

        $walletServiceMock = $this->mock(WalletService::class);
        $walletServiceMock->shouldReceive('reserve')->with($merchantId, 'ETH')->andReturn($wallet);

        $uriMock = $this->mock(PaymentUriGeneratorService::class);
        $uriMock->shouldReceive('generate')->andReturn('ethereum:0xTargetWalletAddress?amount=0.0285');

        /** @var InvoiceService $service */
        $service = app(InvoiceService::class);

        $data = [
            'amount_usd' => 100.00,
            'currency' => 'ETH',
            'order_id' => 'ORDER-999',
            'description' => 'Test payment description',
        ];


        $service->createInvoice($data, $merchantId);
    }
}
