<?php

declare(strict_types=1);

namespace App\Application\Customer\UseCase\Command\UpdateAddress;

use App\Application\Shared\CQRS\Command\CommandInterface;

final readonly class UpdateAddressCommand implements CommandInterface
{
    /**
     * Un champ `null` est un champ absent du PATCH : il reste inchange. Sauf `company`, le seul
     * facultatif d'une adresse : `null` y est une valeur, et `companyProvided` dit si le champ
     * etait la (`"company": null` l'efface) ou omis.
     */
    public function __construct(
        public string $addressId,
        public string $ownerId,
        public ?string $label,
        public ?string $firstname,
        public ?string $lastname,
        public ?string $company,
        public ?string $street,
        public ?string $zipCode,
        public ?string $city,
        public ?string $country,
        public ?string $phone,
        public bool $companyProvided = false,
    ) {
    }
}
