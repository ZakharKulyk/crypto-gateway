<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Payments\Application\Listeners\RecordBlockchainPayment;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        Event::listen(
            BlockchainPaymentDetected::class,
            RecordBlockchainPayment::class
        );
        require __DIR__ . '/routes.php';
    }
}
