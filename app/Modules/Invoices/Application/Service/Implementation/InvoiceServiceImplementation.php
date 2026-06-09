<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Service\Implementation;

use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Application\Service\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Support\Facades\DB;

class InvoiceServiceImplementation implements InvoiceService
{
    public function __construct(
        private RatesProvider              $ratesProvider,
        private PaymentUriGeneratorService $paymentUriGeneratorService
    )
    {
    }


    public function createInvoice(array $data, string $merchantId): Invoice
    {
        $invoice = DB::transaction(function () use ($data, $merchantId) {

            $currencyRate = $this->ratesProvider->getRate($data['currency']);
            $cryptoAmount = $currencyRate->convertFromUsd($data['amount_usd']);

            $wallet = Wallet::query()
                ->where('currency', $data['currency'])
                ->firstOrFail();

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
                'expires_at' => now()->addMinutes(30),
            ]);


            $paymentUri = $this->paymentUriGeneratorService->generate($invoice->currency, $wallet->address, $cryptoAmount);

            $invoice->setAttribute('payment_uri', $paymentUri);

            return $invoice;
        });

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
