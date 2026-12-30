# Départager les adresses ajoutées dans la même seconde

> `b372db0` · *Sort the addresses added in the same second*
> mercredi 30 décembre 2026, 14:53 · 2 fichiers, +15 −1 · sur `main`

## Le changement : `DisplayListAddressQueryHandler.php`

```php
// avant : un texte, précis à la seconde
'createdAt' => static fn (Address $address): string => $address->getCreatedAt()->format('c'),
// après : la date elle-même
'createdAt' => static fn (Address $address): DateTimeImmutable => $address->getCreatedAt(),
```

Le format `c` est celui qu'affiche la réponse, et il s'arrête à la seconde. Trois adresses ajoutées à la
suite étaient donc « égales », et gardaient leur ordre d'ajout même en demandant la plus récente d'abord.
PHP sait comparer deux dates directement, avec leur précision entière.

## Les tests

`testAddressesAddedInTheSameSecondAreSorted` ajoute « Un », « Deux », « Trois » à la suite et attend l'ordre
inverse.

---

[← précédent](2026-12-30-1452-ignore-the-spaces-around-the-fields-of-an-address.md) · [index](README.md) · [suivant →](2026-12-30-1454-find-a-customer-by-an-account-id-in-upper-case.md)
