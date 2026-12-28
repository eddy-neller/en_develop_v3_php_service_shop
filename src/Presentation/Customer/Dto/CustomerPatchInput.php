<?php

declare(strict_types=1);

namespace App\Presentation\Customer\Dto;

use App\Domain\Customer\ValueObject\CustomerStatus;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class CustomerPatchInput
{
    #[Groups(['shop_customer:write'])]
    #[Assert\NotNull]
    #[Assert\Choice(
        choices: [CustomerStatus::ACTIVE, CustomerStatus::DISABLED],
        message: 'The status must be 1 (active) or 2 (disabled).'
    )]
    public ?int $status = null;
}
