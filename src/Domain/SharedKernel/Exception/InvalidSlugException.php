<?php

declare(strict_types=1);

namespace App\Domain\SharedKernel\Exception;

final class InvalidSlugException extends DomainException implements InvalidArgumentInterface
{
    public static function empty(): self
    {
        return new self('Slug cannot be empty.');
    }

    /**
     * Le slug se tire d'un titre : c'est du titre que parle le message, le slug n'est jamais saisi.
     */
    public static function nothingToSlug(): self
    {
        return new self('The title must contain at least one letter or digit.');
    }

    public static function invalidFormat(): self
    {
        return new self('Slug format is invalid.');
    }
}
