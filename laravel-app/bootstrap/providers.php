<?php


use App\Modules\Invoices\InvoicesServiceProvider;
use App\Modules\Merchants\MerchantsServiceProvider;
use App\Modules\Payments\PaymentsServiceProvider;
use App\Modules\Rates\RatesServiceProvider;
use App\Modules\Wallets\WalletsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    InvoicesServiceProvider::class,
    MerchantsServiceProvider::class,
    PaymentsServiceProvider::class,
    WalletsServiceProvider::class,
    RatesServiceProvider::class

];
