# Refuser un prix au-dessus d'un million d'euros

> `8bbb768` · *Refuse a product price above a million euros*
> mercredi 30 décembre 2026, 15:39 · 12 fichiers, +109 −3 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## En bref

Un prix est stocké en centimes, dans un entier. Un entier a une limite, et PHP ne prévient pas quand un
nombre à virgule la dépasse : il range n'importe quoi.

```text
1e300 euros  →  0 centime           →  produit gratuit, enregistré sans erreur
1e17  euros  →  un nombre négatif   →  « un montant ne peut pas être négatif »
```

Deux protections, à deux niveaux : une limite **métier** sur le prix d'un produit, et une limite
**technique** dans l'objet qui représente un montant.

## Fichier par fichier

### `src/Domain/SharedKernel/ValueObject/Money.php`

`fromEuros()` vérifie que le résultat tient dans un entier avant de le convertir. Cela vaut pour tout
montant, pas seulement pour un produit. `INF` et `NAN` sont refusés aussi.

### `src/Domain/Catalog/Model/Product.php`

`MAX_PRICE_IN_EUROS = 1_000_000`, vérifié à la création et au changement de prix : « de quoi arrêter une
faute de frappe avant qu'elle soit en vente ». `reconstitute()` n'est pas concerné : un produit déjà
enregistré au-dessus de la limite reste lisible.

### Les autres

| Fichier | Ce qui change |
|---|---|
| `InvalidProductPriceException.php` *(nouveau)*, `InvalidMoneyException.php` | les deux messages |
| `ProductPostInput.php`, `ProductPatchInput.php` | la même limite, pour une réponse qui nomme le champ |
| `translations/` (deux fichiers), `ProductResource.md` | traductions et documentation |

La limite est écrite dans le Domain **et** dans les DTO. La changer demande de toucher les deux ; si l'on
oublie le Domain, il refuse encore, avec un message moins précis.

## Les tests

La valeur exacte (1 000 000) est acceptée, un centime de plus est refusé, dans le Domain et par l'API.
`MoneyTest` couvre `1e17`, `1e300`, `-1e300`, `INF` et `NAN`.

---

[← précédent](2026-12-30-1536-protect-the-catalog-from-simultaneous-writes.md) · [index](README.md) · [suivant →](2026-12-30-1540-ignore-the-spaces-around-the-fields-of-the-catalog.md)
