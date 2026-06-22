<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Implementations;

use App\Modules\Invoices\Application\Services\InvoiceHistoryService;
use App\Modules\Invoices\Domain\Dto\InvoiceHistoryFilters;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceHistoryServiceImplementation implements InvoiceHistoryService
{

    public function getPaginatedHistory(Merchant $merchant, InvoiceHistoryFilters $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($merchant, $filters)
            ->latest()
            ->paginate($perPage);

    }

    public function exportToCsv(Merchant $merchant, InvoiceHistoryFilters $filters): StreamedResponse
    {
        $query = $this->buildFilteredQuery($merchant, $filters)->latest();

        return new StreamedResponse(function () use ($query) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Invoice ID', 'Status', 'Amount USD',
                'Amount Crypto', 'Currency', 'Wallet Address', 'Created At'
            ]);

            $query->chunkById(500, function ($invoices) use ($handle) {
                /** @var Invoice $invoice */
                foreach ($invoices as $invoice) {
                    fputcsv($handle, [
                        $invoice->id,
                        $invoice->status->value,
                        $invoice->amount_usd,
                        $invoice->amount_crypto,
                        $invoice->currency,
                        $invoice->wallet_address,
                        $invoice->created_at?->toDateTimeString() ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="invoices_export_' . now()->format('Y_m_d_His') . '.csv"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function buildFilteredQuery(Merchant $merchant, InvoiceHistoryFilters $filters)
    {
        $query = Invoice::query()->forMerchant($merchant);

        if ($filters->status) {
            $query->where('status', $filters->status);
        }

        if ($filters->currency) {
            $query->withCurrency(strtoupper($filters->currency));
        }

        $query->filteredDates($filters->dateFrom, $filters->dateTo);


        return $query;
    }
}
