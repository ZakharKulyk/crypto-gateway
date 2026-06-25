<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Exceptions;

use RuntimeException;

class TronGridHttpException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        string $message = ''
    ) {
        parent::__construct($message ?: "TronGrid HTTP request failed with status: {$status}");
    }
}
