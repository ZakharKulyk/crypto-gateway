<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Implementations;

use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Application\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceServiceImplementation implements InvoiceService
{
    private const INVOICE_TTL_MINUTES = 30;

    public function __construct(
        private RatesProvider              $ratesProvider,
        private PaymentUriGeneratorService $paymentUriGeneratorService,
        private WalletService              $walletService,
    ) {
    }


    public function createInvoice(array $data, string $merchantId): Invoice
    {
        $currencyRate = $this->ratesProvider->getRate($data['currency']);
        $cryptoAmount = $currencyRate->convertFromUsd($data['amount_usd']);

        $invoice = DB::transaction(function () use ($data, $merchantId, $currencyRate, $cryptoAmount) {
            $wallet = $this->walletService->reserve($merchantId, $data['currency']);

            $invoice = Invoice::create([
                'merchant_id' => $merchantId,
                'amount_usd' => $data['amount_usd'],
                'amount_crypto' => $cryptoAmount,
                'currency' => $data['currency'],
                'rate_at_creation' => $currencyRate->usdRate,
                'rate_source' => $currencyRate->source,
                'wallet_address' => $wallet->address,
                'wallet_id' => $wallet->id,
                'status' => InvoiceStatus::PENDING,
                'order_id' => $data['order_id'] ?? null,
                'description' => $data['description'] ?? null,
                'redirect_url' => $data['redirect_url'] ?? null,
                'expires_at' => now()->addMinutes(self::INVOICE_TTL_MINUTES),
            ]);

            Log::info("Invoice created", [
                'invoice_id' => $invoice->id,
                'merchant_id' => $merchantId,
                'amount_usd' => $data['amount_usd'],
                'amount_crypto' => $cryptoAmount,
                'currency' => $data['currency'],
                'wallet_address' => $wallet->address,
                'module' => 'Invoices',
                'layer' => 'Application/Service',
            ]);


            $paymentUri = $this->paymentUriGeneratorService->generate($invoice->currency, $wallet->address, $cryptoAmount);

            $invoice->payment_uri = $paymentUri;

            $invoice->save();

            return $invoice;
        }, 3);

        event(new InvoiceCreated(
            invoiceId: (string)$invoice->id,
            merchantId: $invoice->merchant_id,
            amountUsd: (float)$invoice->amount_usd,
            amountCrypto: (string)$invoice->amount_crypto,
            currency: $invoice->currency,
        ));

        return $invoice;
    }

    public function expireExpiredInvoices(): int
    {
        return Invoice::pending()
            ->where('expires_at', '<=', now())
            ->update([
                'status' => InvoiceStatus::EXPIRED
            ]);
    }
}
