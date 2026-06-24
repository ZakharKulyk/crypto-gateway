<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Exceptions;


use RuntimeException;

class BlockstreamHttpException extends RuntimeException
{
    public function __construct(
        public readonly int     $status,
        public readonly ?string $body = null,
        string                  $message = 'Blockstream HTTP request failed'
    )
    {
        parent::__construct($message . ": {$status}");
    }
}
