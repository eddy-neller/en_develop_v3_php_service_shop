<?php

declare(strict_types=1);

namespace App\Application\Customer\ReadModel;

use App\Domain\Customer\Model\Address;
use App\Domain\Customer\Model\Customer;
use DateTimeImmutable;

final readonly class CustomerItem
{
    /**
     * @param list<AddressItem> $addresses
     */
    public function __construct(
        public string $id,
        public ?string $userAccountId,
        public int $status,
        public bool $accountDeleted,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public array $addresses,
    ) {
    }

    /**
     * @param list<AddressItem> $addresses
     */
    public static function fromCustomer(Customer $customer, array $addresses = []): self
    {
        return new self(
            id: $customer->getId()->toString(),
            userAccountId: $customer->getUserAccountId()?->toString(),
            status: $customer->getStatus()->toInt(),
            accountDeleted: $customer->isAccountDeleted(),
            createdAt: $customer->getCreatedAt(),
            updatedAt: $customer->getUpdatedAt(),
            addresses: $addresses,
        );
    }

    /**
     * Le client et ses adresses, la plus recente d'abord : ce que montrent sa fiche, et la reponse a tout
     * ce qui le modifie. Elles arrivent avec lui, dans le meme document.
     */
    public static function withAddresses(Customer $customer): self
    {
        $addresses = $customer->getAddresses();
        usort(
            $addresses,
            static fn (Address $leftAddress, Address $rightAddress): int => $rightAddress->getCreatedAt() <=> $leftAddress->getCreatedAt(),
        );

        return self::fromCustomer($customer, array_map(AddressItem::fromAddress(...), $addresses));
    }
}
