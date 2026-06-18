<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services;

interface PaymentUriGeneratorService
{
    public function generate(string $currency, string $address, string|float $amount): string;

}
