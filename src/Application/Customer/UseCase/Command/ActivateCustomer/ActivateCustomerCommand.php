<?php

declare(strict_types=1);

namespace App\Application\Customer\UseCase\Command\ActivateCustomer;

use App\Application\Shared\CQRS\Command\CommandInterface;

final readonly class ActivateCustomerCommand implements CommandInterface
{
    public function __construct(
        public string $customerId,
    ) {
    }
}
