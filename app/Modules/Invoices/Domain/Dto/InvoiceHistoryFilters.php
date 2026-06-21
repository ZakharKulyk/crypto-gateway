<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Dto;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;

readonly class InvoiceHistoryFilters
{

    public function __construct(
        public ?InvoiceStatus $status,
        public ?string        $currency,
        public ?string        $dateFrom,
        public ?string        $dateTo,
    )
    {
    }

    public static function fromRequest(array $request): self
    {
        return new self(
            status: isset($request['status']) ? InvoiceStatus::from($request['status']) : null,
            currency: $request['currency'] ?? null,
            dateFrom: $request['date_from'] ?? null,
            dateTo: $request['date_to'] ?? null,
        );
    }

}
