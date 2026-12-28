<?php

declare(strict_types=1);

namespace App\Domain\Customer\Exception;

use App\Domain\SharedKernel\Exception\ConflictInterface;

final class CustomerAccountDeletedException extends CustomerDomainException implements ConflictInterface
{
    public function __construct()
    {
        parent::__construct('The user account of this customer was deleted: it cannot be reactivated.');
    }
}
