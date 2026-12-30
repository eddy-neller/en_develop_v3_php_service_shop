<?php

declare(strict_types=1);

namespace App\Domain\Customer\Model;

use App\Domain\Customer\Event\Address\AddressAddedEvent;
use App\Domain\Customer\Event\Address\AddressRemovedEvent;
use App\Domain\Customer\Event\Address\AddressUpdatedEvent;
use App\Domain\Customer\Event\Address\DefaultAddressChangedEvent;
use App\Domain\Customer\Event\Customer\CustomerActivatedEvent;
use App\Domain\Customer\Event\Customer\CustomerCreatedEvent;
use App\Domain\Customer\Event\Customer\CustomerDisabledEvent;
use App\Domain\Customer\Exception\AddressLimitReachedException;
use App\Domain\Customer\Exception\AddressNotFoundException;
use App\Domain\Customer\Exception\CustomerAccountDeletedException;
use App\Domain\Customer\Exception\CustomerDisabledException;
use App\Domain\Customer\Exception\CustomerWithoutAccountException;
use App\Domain\Customer\ValueObject\AddressId;
use App\Domain\Customer\ValueObject\CustomerId;
use App\Domain\Customer\ValueObject\CustomerStatus;
use App\Domain\Customer\ValueObject\UserAccountId;
use App\Domain\SharedKernel\Event\DomainEventTrait;
use DateTimeImmutable;
use LogicException;

/**
 * Racine d'agregat. Elle porte ses adresses (voir `Address`) et garantit au plus
 * `MAX_ADDRESSES`, avec exactement une adresse
 * par defaut des qu'il en existe au moins une.
 */
final class Customer
{
    use DomainEventTrait;

    public const int MAX_ADDRESSES = 5;

    /**
     * @param list<Address> $addresses
     */
    private function __construct(
        private CustomerId $id,
        private ?UserAccountId $userAccountId,
        private CustomerStatus $status,
        private array $addresses,
        private bool $accountDeleted,
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {
    }

    public static function create(
        CustomerId $id,
        DateTimeImmutable $now,
        ?UserAccountId $userAccountId = null,
    ): self {
        $customer = new self(
            id: $id,
            userAccountId: $userAccountId,
            status: CustomerStatus::active(),
            addresses: [],
            accountDeleted: false,
            createdAt: $now,
            updatedAt: $now,
        );

        $customer->recordEvent(new CustomerCreatedEvent($id, $userAccountId, $now));

        return $customer;
    }

    /**
     * Verifie ce que MongoDB ne sait pas garantir : a qui sont les adresses, et laquelle est celle
     * par defaut ; et qu'un client dont le compte est supprime est bien desactive. Le plafond `MAX_ADDRESSES` n'y est **pas** verifie, et c'est voulu : le baisser
     * rendrait illisibles les clients qui le depassent deja.
     *
     * @param list<Address> $addresses
     *
     * @throws LogicException document incoherent : un bug, jamais une saisie
     */
    public static function reconstitute(
        CustomerId $id,
        CustomerStatus $status,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
        ?UserAccountId $userAccountId = null,
        array $addresses = [],
        bool $accountDeleted = false,
    ): self {
        self::assertAddressesBelongTo($id, $addresses);
        self::assertExactlyOneDefaultAddress($id, $addresses);
        self::assertDeletedAccountIsDisabled($id, $status, $accountDeleted);

        return new self(
            id: $id,
            userAccountId: $userAccountId,
            status: $status,
            addresses: $addresses,
            accountDeleted: $accountDeleted,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }

    /**
     * Un administrateur revient sur une desactivation. Refuse si le compte n'existe plus : personne
     * ne pourrait se servir de ce client.
     *
     * Sort tot si le client est deja actif : reactiver deux fois ne republie pas l'evenement.
     */
    public function activate(DateTimeImmutable $now): void
    {
        $this->assertAccountNotDeleted();

        if ($this->status->isActive()) {
            return;
        }

        $this->status = CustomerStatus::active();
        $this->touch($now);

        $this->recordEvent(new CustomerActivatedEvent($this->id, $this->userAccountId, $now));
    }

    /**
     * Regle reprise du monolithe, sans raison ecrite a l'epoque : un client sans compte ne se
     * desactive pas. Elle passe avant le court-circuit d'idempotence, comme quand elle vivait dans
     * le handler.
     */
    public function disable(DateTimeImmutable $now): void
    {
        $this->assertHasAccount();

        if ($this->status->isDisabled()) {
            return;
        }

        $this->status = CustomerStatus::disabled();
        $this->touch($now);

        $this->recordEvent(new CustomerDisabledEvent($this->id, $this->userAccountId, $now));
    }

    /**
     * Le compte n'existe plus chez son emetteur : le client est desactive, et le reste. Ses adresses
     * partent avec le compte : un nom, une rue, un telephone, que plus personne ne pourrait effacer.
     *
     * Le fait se retient meme si un administrateur l'avait deja desactive, sinon il pourrait le
     * reactiver ensuite. Dans ce cas aucun evenement ne part : le cache ne garde que
     * des clients actifs, il n'y a rien a purger.
     */
    public function markAccountDeleted(DateTimeImmutable $now): void
    {
        if ($this->accountDeleted) {
            return;
        }

        $this->disable($now);
        $this->accountDeleted = true;
        $this->addresses = [];
        $this->touch($now);
    }

    /**
     * Garde des operations du client lui-meme (panier, adresses). Les operations d'administration
     * ne la consultent pas : un admin doit pouvoir lire et desactiver un client deja desactive.
     */
    public function assertActive(): void
    {
        if ($this->status->isDisabled()) {
            throw new CustomerDisabledException();
        }
    }

    /**
     * La premiere adresse devient le defaut : sans cela un client aurait des adresses mais
     * aucune selectionnee, etat qu'aucune lecture ne sait presenter.
     */
    public function addAddress(
        AddressId $addressId,
        string $label,
        string $firstname,
        string $lastname,
        string $street,
        string $zipCode,
        string $city,
        string $country,
        string $phone,
        DateTimeImmutable $now,
        ?string $company = null,
    ): void {
        $this->assertRoomForAnAddress();

        $this->addresses[] = Address::create(
            id: $addressId,
            ownerId: $this->id,
            label: $label,
            firstname: $firstname,
            lastname: $lastname,
            street: $street,
            zipCode: $zipCode,
            city: $city,
            country: $country,
            phone: $phone,
            now: $now,
            company: $company,
            isDefault: [] === $this->addresses,
        );

        $this->touch($now);

        $this->recordEvent(new AddressAddedEvent($this->id, $this->userAccountId, $addressId, $now));
    }

    public function updateAddress(
        AddressId $addressId,
        string $label,
        string $firstname,
        string $lastname,
        string $street,
        string $zipCode,
        string $city,
        string $country,
        string $phone,
        DateTimeImmutable $now,
        ?string $company = null,
    ): void {
        $address = $this->getAddress($addressId);

        $address->update(
            label: $label,
            firstname: $firstname,
            lastname: $lastname,
            street: $street,
            zipCode: $zipCode,
            city: $city,
            country: $country,
            phone: $phone,
            now: $now,
            company: $company,
        );

        $this->touch($now);

        $this->recordEvent(new AddressUpdatedEvent($this->id, $this->userAccountId, $addressId, $now));
    }

    /**
     * Retirer le defaut promeut la plus ancienne restante, faute de quoi le client garderait
     * des adresses sans defaut. L'ordre de promotion (`createdAt` puis `id`) reproduit celui
     * de la requete qu'il remplace : deux adresses creees dans la meme seconde doivent etre
     * departagees de facon deterministe, sinon le choix depend de l'ordre de stockage.
     */
    public function removeAddress(AddressId $addressId, DateTimeImmutable $now): void
    {
        $address = $this->getAddress($addressId);
        $wasDefault = $address->isDefault();

        $this->addresses = array_values(array_filter(
            $this->addresses,
            static fn (Address $candidate): bool => !$candidate->getId()->equals($addressId),
        ));

        $this->touch($now);

        $this->recordEvent(new AddressRemovedEvent($this->id, $this->userAccountId, $addressId, $now));

        if (!$wasDefault) {
            return;
        }

        $replacement = $this->oldestAddress();
        if (null === $replacement) {
            return;
        }

        $replacement->markAsDefault($now);

        $this->recordEvent(new DefaultAddressChangedEvent(
            $this->id,
            $this->userAccountId,
            $replacement->getId(),
            $now,
        ));
    }

    public function changeDefaultAddress(AddressId $addressId, DateTimeImmutable $now): void
    {
        $target = $this->getAddress($addressId);

        if ($target->isDefault()) {
            return;
        }

        foreach ($this->addresses as $address) {
            if ($address->isDefault()) {
                $address->unsetDefault($now);
            }
        }

        $target->markAsDefault($now);
        $this->touch($now);

        $this->recordEvent(new DefaultAddressChangedEvent($this->id, $this->userAccountId, $addressId, $now));
    }

    /**
     * Rend une copie : une adresse ne change que par son client, qui garantit une seule adresse par
     * defaut.
     */
    public function findAddress(AddressId $addressId): ?Address
    {
        $address = $this->ownAddress($addressId);

        return null === $address ? null : clone $address;
    }

    /**
     * Rend des copies, pour la meme raison que `findAddress()`.
     *
     * @return list<Address>
     */
    public function getAddresses(): array
    {
        return array_map(static fn (Address $address): Address => clone $address, $this->addresses);
    }

    public function getId(): CustomerId
    {
        return $this->id;
    }

    public function getUserAccountId(): ?UserAccountId
    {
        return $this->userAccountId;
    }

    public function getStatus(): CustomerStatus
    {
        return $this->status;
    }

    public function isAccountDeleted(): bool
    {
        return $this->accountDeleted;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @param list<Address> $addresses
     */
    private static function assertAddressesBelongTo(CustomerId $id, array $addresses): void
    {
        foreach ($addresses as $address) {
            if (!$address->belongsTo($id)) {
                throw new LogicException(sprintf('Customer "%s" holds an address of another customer.', $id->toString()));
            }
        }
    }

    /**
     * @param list<Address> $addresses
     */
    private static function assertExactlyOneDefaultAddress(CustomerId $id, array $addresses): void
    {
        $defaults = count(array_filter($addresses, static fn (Address $address): bool => $address->isDefault()));

        if ([] !== $addresses && 1 !== $defaults) {
            throw new LogicException(sprintf('Customer "%s" must have exactly one default address, %d found.', $id->toString(), $defaults));
        }
    }

    private static function assertDeletedAccountIsDisabled(CustomerId $id, CustomerStatus $status, bool $accountDeleted): void
    {
        if ($accountDeleted && !$status->isDisabled()) {
            throw new LogicException(sprintf('Customer "%s" is active but its account was deleted.', $id->toString()));
        }
    }

    private function assertAccountNotDeleted(): void
    {
        if ($this->accountDeleted) {
            throw new CustomerAccountDeletedException();
        }
    }

    private function assertHasAccount(): void
    {
        if (null === $this->userAccountId) {
            throw new CustomerWithoutAccountException();
        }
    }

    private function assertRoomForAnAddress(): void
    {
        if (count($this->addresses) >= self::MAX_ADDRESSES) {
            throw new AddressLimitReachedException();
        }
    }

    private function getAddress(AddressId $addressId): Address
    {
        return $this->ownAddress($addressId) ?? throw new AddressNotFoundException();
    }

    private function ownAddress(AddressId $addressId): ?Address
    {
        return array_find($this->addresses, static fn (Address $address): bool => $address->getId()->equals($addressId));
    }

    private function oldestAddress(): ?Address
    {
        $candidates = $this->addresses;

        usort($candidates, static fn (Address $firstAddress, Address $secondAddress): int => [
            $firstAddress->getCreatedAt(), $firstAddress->getId()->toString(),
        ] <=> [
            $secondAddress->getCreatedAt(), $secondAddress->getId()->toString(),
        ]);

        return $candidates[0] ?? null;
    }

    private function touch(DateTimeImmutable $now): void
    {
        $this->updatedAt = $now;
    }
}
