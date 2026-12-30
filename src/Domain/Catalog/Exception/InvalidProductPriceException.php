<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Exception;

use App\Domain\SharedKernel\Exception\InvalidArgumentInterface;

final class InvalidProductPriceException extends CatalogDomainException implements InvalidArgumentInterface
{
    public static function tooHigh(int $max): self
    {
        return new self('Product price must be at most %max% euros.', parameters: ['%max%' => $max]);
    }
}
