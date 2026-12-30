<?php

declare(strict_types=1);

namespace App\Application\Customer\UseCase\Query\DisplayCustomer;

use App\Application\Customer\Port\CustomerRepositoryInterface;
use App\Application\Customer\ReadModel\CustomerItem;
use App\Application\Shared\CQRS\Query\QueryHandlerInterface;
use App\Domain\Customer\Exception\CustomerNotFoundException;
use App\Domain\Customer\ValueObject\CustomerId;

final readonly class DisplayCustomerQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private CustomerRepositoryInterface $repository,
    ) {
    }

    public function handle(DisplayCustomerQuery $query): CustomerItem
    {
        $customer = $this->repository->findById(CustomerId::fromString($query->customerId));
        if (null === $customer) {
            throw new CustomerNotFoundException();
        }

        return CustomerItem::withAddresses($customer);
    }
}
