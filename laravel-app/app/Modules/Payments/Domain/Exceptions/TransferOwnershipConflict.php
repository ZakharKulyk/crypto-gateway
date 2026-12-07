<?php

declare(strict_types=1);

namespace App\Modules\Payments\Domain\Exceptions;

use DomainException;

class TransferOwnershipConflict extends DomainException
{
}
