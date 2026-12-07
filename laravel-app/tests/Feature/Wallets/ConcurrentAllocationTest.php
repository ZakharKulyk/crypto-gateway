<?php

declare(strict_types=1);

namespace Tests\Feature\Wallets;

use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class ConcurrentAllocationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_creators_competing_for_the_last_address_create_one_invoice(): void
    {
        if (DB::getDriverName() !== 'mysql' || !function_exists('pcntl_fork')) {
            $this->markTestSkipped('Requires a MySQL test database and pcntl.');
        }

        $merchant = Merchant::factory()->create();
        Wallet::factory()->ethereum()->create(['network' => 'sepolia', 'merchant_id' => $merchant->id]);
        $rate = new CurrencyRate('ETH', 1000, 'test', now()->toISOString());
        $this->mock(RatesProvider::class)->shouldReceive('getRate')->andReturn($rate);
        $create = fn () => app(InvoiceService::class)->createInvoice(
            ['currency' => 'ETH', 'amount_usd' => 100], $merchant->id
        );
        DB::purge();
        [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->fail('Could not fork competing creator.');
        }
        if ($pid === 0) {
            fclose($parent);
            try {
                fgets($child);
                fwrite($child, "ready\n");
                $create();
                exit(1);
            } catch (WalletNotFoundException) {
                exit(0);
            } catch (Throwable $error) {
                fwrite(STDERR, $error->getMessage().PHP_EOL);
                exit(2);
            }
        }

        fclose($child);
        try {
            DB::transaction(function () use ($create, $parent) {
                $create();
                fwrite($parent, "start\n");
                stream_set_timeout($parent, 5);
                $this->assertSame("ready\n", fgets($parent));
            });
        } finally {
            fclose($parent);
            pcntl_waitpid($pid, $status);
        }
        $this->assertTrue(pcntl_wifexited($status));
        $this->assertSame(0, pcntl_wexitstatus($status));
        $this->assertDatabaseCount('invoices', 1);
    }
}
