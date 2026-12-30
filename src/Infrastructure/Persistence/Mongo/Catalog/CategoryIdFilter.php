<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mongo\Catalog;

use App\Domain\Catalog\ValueObject\CategoryId;
use App\Domain\SharedKernel\Exception\InvalidUuidException;

/**
 * La categorie designee par un filtre de liste : son identifiant, ou l'IRI que l'API rend
 * (`/api/shop/categories/<uuid>`), en minuscules ou en majuscules.
 */
final readonly class CategoryIdFilter
{
    /**
     * @return string|null `null` quand le filtre ne designe rien de lisible : il est alors ignore
     */
    public static function fromRaw(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $path = (string) parse_url(trim($value), PHP_URL_PATH);

        try {
            return CategoryId::fromString(basename($path))->toString();
        } catch (InvalidUuidException) {
            return null;
        }
    }
}
