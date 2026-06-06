<?php

declare(strict_types=1);

namespace App\Modules\Rates\Providers;


use App\Modules\Rates\Domain\Dto\RatesResponse;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use Illuminate\Http\Client\Response;


interface RatesProvider
{

    public function getRates(): RatesResponse;

    public function getRate(string $currency): CurrencyRate;

    public function flushCache(): void;

    public function isHealthy(): bool;

}
