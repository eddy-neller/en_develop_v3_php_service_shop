# Cent éléments par page, pas plus

> `ccff75a` · *Cap itemsPerPage at 100 to bound Cache-Tags*
> vendredi 11 décembre 2026, 03:35 · 2 fichiers, +68 −2

## En bref

Chaque liste du catalogue porte un en-tête `Cache-Tags`, qui énumère l'adresse de **chaque** élément servi. C'est ce qui permet à
Varnish de savoir quoi vider. À 80 octets l'adresse, mille produits font 80 Ko d'en-tête, et aucun serveur ne l'accepte.

Sans plafond, aucun réglage de taille ne peut suffire. Le plafond vient donc en premier ; les serveurs sont ajustés dans la foulée
(`d0bfbf9`).

## Fichier par fichier

### `src/Application/Shared/ReadModel/Pagination.php`

```php
min((int) $itemsValue, self::MAX_ITEMS_PER_PAGE)
```

Demander 1 000 éléments en rend 100, **sans erreur**. C'est le comportement habituel d'API Platform, et une liste plus courte vaut
mieux qu'un refus : le nombre de pages est renvoyé, le client peut continuer.

Le plafond est dans les deux constructeurs, celui qui lit les paramètres de l'adresse et celui qui reçoit des nombres. Un seul aurait
laissé une porte.

### `PaginationTest.php` *(nouveau)*

| Cas | Résultat |
|---|---|
| 100 | 100 |
| **101** | 100 |
| 1 000 | 100 |
| 0, négatif, texte | la valeur par défaut, 30 |

## Ce qu'il ne faut pas faire

Relever ce nombre seul. Le commentaire du code le dit : nginx, Varnish et Kong sont réglés **pour** cent éléments. À deux cents, la
liste répondrait 502, alors que l'application aurait répondu correctement.

## Ce qui n'a pas changé

Le commit précise qu'aucun écran ne demandait plus de cent éléments.

---

[← précédent](2026-12-02-0749-tie-the-no-output-dto-decision-to-api-platforms-dto-as-a.md) · [index](README.md) · [suivant →](2026-12-11-0335-size-nginx-and-varnish-for-cache-tags.md)
