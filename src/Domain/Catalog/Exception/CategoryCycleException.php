<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Exception;

/**
 * Placer une categorie sous elle-meme ou sous une de ses descendantes la detacherait de toute
 * racine, avec sa branche entiere.
 *
 * Sans interface semantique, donc **400** : c'est le statut que la regle avait deja quand elle
 * vivait dans le handler, et le changer modifierait le contrat de l'API.
 */
final class CategoryCycleException extends CatalogDomainException
{
    public static function parentIsItself(): self
    {
        return new self('Category cannot be its own parent.');
    }

    public static function parentIsDescendant(): self
    {
        return new self('Category cannot be moved below one of its descendants.');
    }
}
