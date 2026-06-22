<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services;

use App\Modules\Invoices\Domain\Dto\InvoiceHistoryFilters;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface InvoiceHistoryService
{

    public function getPaginatedHistory(Merchant $merchant, InvoiceHistoryFilters $filters, int $perPage): LengthAwarePaginator;

    public function exportToCsv(Merchant $merchant, InvoiceHistoryFilters $filters): StreamedResponse;
}
