# Une page démesurée rend une liste vide, et non une erreur 500

> `94452bb` · *Answer an empty list for a page beyond any integer*
> lundi 28 décembre 2026, 22:36 · 3 fichiers, +29 −2 · sur `main`

## En bref

`?page=9223372036854775807` faisait répondre 500 à toutes les listes paginées. Cette valeur est le plus
grand entier de PHP. Multipliée par le nombre d'éléments par page, elle dépasse un entier : PHP rend
alors un **flottant**, que la base refuse comme décalage.

```text
page = 9223372036854775807
(page - 1) × 100  →  9.2e+20 (float)  →  base : erreur  →  500
page ramenée à 92233720368547758  →  décalage entier  →  liste vide, 200
```

## Le changement : `src/Application/Shared/ReadModel/Pagination.php`

Une constante `MAX_PAGE`, égale à `PHP_INT_MAX / MAX_ITEMS_PER_PAGE`, et un `min()` dans les deux
fabriques (`fromRaw()` pour l'URL, `fromValues()` pour le code). La page reste très loin après la
dernière : la réponse est une liste vide, pas une erreur.

**Pourquoi pas un 400 ?** Une page trop grande est déjà traitée comme une page vide. Une page absurde
suit la même règle, sans cas particulier.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testTheOffsetOfTheLastPossiblePageIsStillAnInteger` | le décalage tient dans un entier, par les deux fabriques, et la page reste énorme (elle n'est pas ramenée à 1) |
| `testColCatalogProductIsEmptyOnTheLargestPageARequestCanName` | la vraie requête répond 200 et `[]` |

Le même correctif existe dans les trois services.

---

[← précédent](2026-12-28-1827-describe-the-api-responses-in-the-openapi-schema.md) · [index](README.md) · [suivant →](2026-12-28-2238-ignore-an-unreadable-text-in-the-list-filters.md)
