<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Service;


use App\Modules\Payments\Domain\Models\Payment;

interface PaymentService
{
    public function upsertFromBlockchain(array $paymentData, Invoice $invoice): Payment

}
