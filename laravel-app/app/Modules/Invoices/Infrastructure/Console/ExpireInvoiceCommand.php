<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Infrastructure\Console;

use App\Modules\Invoices\Application\Services\InvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireInvoiceCommand extends Command
{
    protected $signature = 'invoices:expire';
    protected $description = 'Expire overdue invoices';

    public function __construct(private InvoiceService $invoiceService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $affectedRows = $this->invoiceService->expireExpiredInvoices();

        if ($affectedRows > 0) {
            Log::info("Expired {$affectedRows} overdue invoices.");
            $this->info("Successfully expired {$affectedRows} invoices.");
        }

        return Command::SUCCESS;
    }

}
