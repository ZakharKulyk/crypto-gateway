<?php


declare(strict_types=1);


namespace App\Modules\Invoices\Infrastructure\Console;

use App\Modules\Invoices\Application\Jobs\CheckInvoicePaymentJob;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Console\Command;

class DispatchInvoiceScannerCommand extends Command
{
    protected $signature = 'invoices:dispatch-scanners';
    protected $description = 'Dispatches payment checking jobs for active invoices';

    public function handle(): void
    {
        $activeInvoices = Invoice::query()
            ->whereIn('status', [
                InvoiceStatus::PENDING,
                InvoiceStatus::CONFIRMING,
            ])
            ->get();

        foreach ($activeInvoices as $invoice) {
            CheckInvoicePaymentJob::dispatch($invoice->id);
        }

        $this->info('Jobs successfully dispatched for ' . $activeInvoices->count() . ' invoices.');
    }
}
