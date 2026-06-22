<?php


use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Auth\AuthServiceProvider;
use App\Modules\Invoices\InvoicesServiceProvider;
use App\Modules\Merchants\MerchantsServiceProvider;
use App\Modules\Payments\PaymentsServiceProvider;
use App\Modules\Rates\RatesServiceProvider;
use App\Modules\Users\UsersServiceProvider;
use App\Modules\Wallets\WalletsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdminServiceProvider::class,
    AuthServiceProvider::class,
    InvoicesServiceProvider::class,
    MerchantsServiceProvider::class,
    PaymentsServiceProvider::class,
    UsersServiceProvider::class,
    WalletsServiceProvider::class,
    RatesServiceProvider::class

];
