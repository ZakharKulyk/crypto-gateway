<?php

declare(strict_types=1);

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Rates\Providers\RatesProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;

const QUEUE_MARKER = 'ci:compose:worker';

function prepareSmokeData(): void
{
    if (config('queue.default') !== 'database' || config('cache.default') !== 'database') {
        throw new RuntimeException('The smoke test requires the database queue and cache.');
    }

    $invoice = Invoice::factory()->create([
        'currency' => 'ETH',
        'status' => InvoiceStatus::PENDING,
        'expires_at' => now()->subMinutes(5),
    ]);

    $queueMarker = QUEUE_MARKER;
    Bus::dispatch(CallQueuedClosure::create(static function () use ($queueMarker): void {
        Cache::put($queueMarker, 'processed', 300);
    }));

    echo $invoice->getKey(), PHP_EOL;
}

function verifyRates(RatesProvider $provider): void
{
    $rates = $provider->getRates();

    if ($rates->source !== 'go-service' || $rates->isStale) {
        throw new RuntimeException('Expected fresh rates from the Go service.');
    }

    foreach (['BTC' => 65000.0, 'ETH' => 3200.0, 'USDT' => 1.0] as $currency => $expected) {
        $rate = $rates->get($currency);
        if ($rate->usdRate !== $expected || $rate->source !== 'ci-fixture') {
            throw new RuntimeException("Unexpected smoke rate for {$currency}.");
        }
    }
}

try {
    require __DIR__ . '/../../vendor/autoload.php';

    /** @var Application $app */
    $app = require __DIR__ . '/../../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    switch ($argv[1] ?? '') {
        case 'prepare':
            prepareSmokeData();
            break;
        case 'rates':
            verifyRates($app->make(RatesProvider::class));
            break;
        case 'worker':
            exit(Cache::get(QUEUE_MARKER) === 'processed' ? 0 : 1);
        case 'scheduler':
            $invoice = Invoice::query()->findOrFail($argv[2] ?? '');
            exit($invoice->status === InvoiceStatus::EXPIRED ? 0 : 1);
        default:
            throw new InvalidArgumentException('Expected prepare, rates, worker or scheduler.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error::class . ': ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
