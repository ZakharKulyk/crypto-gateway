<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Invoices\Application\Services\InvoiceHistoryService;
use App\Modules\Invoices\Domain\Dto\InvoiceHistoryFilters;
use App\Modules\Invoices\Http\Requests\InvoiceHistoryRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceHistoryController extends Controller
{

    public function __construct(private InvoiceHistoryService $historyService)
    {
    }

    public function index(InvoiceHistoryRequest $request): JsonResponse
    {
        $merchant = $request->user('merchant_api');

        $filters = InvoiceHistoryFilters::fromRequest($request->validated());

        $paginatedInvoices = $this->historyService->getPaginatedHistory($merchant, $filters, 20);

        return response()->json($paginatedInvoices);
    }

    public function export(InvoiceHistoryRequest $request): StreamedResponse
    {
        $merchant = $request->user('merchant_api');

        $filters = InvoiceHistoryFilters::fromRequest($request->validated());

        return $this->historyService->exportToCsv($merchant, $filters);
    }

}
