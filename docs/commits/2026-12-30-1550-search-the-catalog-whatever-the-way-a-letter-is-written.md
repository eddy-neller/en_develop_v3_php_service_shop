# Chercher dans le catalogue quelle que soit l'écriture d'une lettre

> `38f038f` · *Search the catalog whatever the way a letter is written*
> mercredi 30 décembre 2026, 15:50 · 6 fichiers, +65 −17 · sur `main`

## En bref

Une même lettre peut s'écrire de plusieurs façons, et la recherche n'en connaissait qu'une partie :

| Écriture | Exemple | Avant |
|---|---|---|
| accent collé à la lettre | `é` (un caractère) | « etui » trouvait « Étui » par `q`, mais pas par les filtres `title`, `subtitle`, `description` |
| accent à part | `e` + `´` (deux caractères, texte copié depuis un Mac) | pas trouvé |
| ligature | `œ` et `oe` | pas trouvé |

## Fichier par fichier

### `src/Infrastructure/Persistence/Mongo/Catalog/TextSearch.php`

La recherche construit une expression régulière. Elle procède en trois temps :

1. **Réduire** ce qui est cherché : forme NFC (les accents à part sont recollés), minuscules, puis lettres
   sans accent. « Vélo » devient `velo`.
2. **Échapper** le texte, pour qu'une saisie comme `oe+` ne devienne jamais un motif.
3. **Élargir** chaque lettre : `e` devient `[eèéêë]`, suivi d'un éventuel accent à part ; `oe` devient « o
   puis e, **ou** œ ».

L'ordre 2 puis 3 est ce qui protège : échapper après élargir détruirait les motifs que l'on vient d'écrire.

### `MongoProductRepository.php`

Les filtres `title`, `subtitle` et `description` passent par `TextSearch`, au lieu de leur propre
expression. Le contrôle d'UTF-8 ajouté par `1f82c8f` y est déjà : il n'est donc pas perdu.

### `ProductResource.php` et sa documentation

La documentation disait « les accents comptent » pour ces trois filtres. Elle décrit la nouvelle règle.

## Les tests

`testListSearchesEveryWayToWriteALetter` croise sept titres et onze recherches, dont deux témoins : `cour`
ne trouve **pas** « Cœur », et `oe+` ne trouve que le titre qui contient vraiment un `+`.

## À retenir

Chercher `CŒ` trouve aussi « Coexister » : pour la recherche, `œ` et `oe` sont la même chose, dans les deux
sens. C'est voulu.

---

[← précédent](2026-12-30-1549-remove-the-product-sort-by-category-title.md) · [index](README.md) · [suivant →](2026-12-30-2008-cover-the-cart-api-case-by-case.md)
