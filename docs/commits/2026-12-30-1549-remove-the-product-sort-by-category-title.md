# Retirer le tri des produits par titre de catégorie

> `5e980a4` · *Remove the product sort by category title*
> mercredi 30 décembre 2026, 15:49 · 6 fichiers, +6 −12 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## En bref

`order[category.title]` figurait dans la documentation et dans la liste des tris acceptés. Le repository
l'ignorait, avec un commentaire pour le dire : la catégorie vit dans une autre collection, et MongoDB ne
trie pas sur elle sans une requête d'un autre genre. Promettre un tri qui ne trie pas est pire que ne pas
l'offrir.

## Fichier par fichier

| Fichier | Ce qui change |
|---|---|
| `DisplayListProductQuery.php` | `category.title` quitte `SORT_FIELDS` |
| `ProductResource.php` | il quitte aussi le schéma OpenAPI |
| `MongoProductRepository.php` | le commentaire d'excuse disparaît |
| `docs/…/ProductResource.md` | trois champs de tri, plus quatre |

## Ce qui n'a pas changé

Une requête qui l'envoie encore reçoit la même réponse qu'avant : un tri inconnu est ignoré, et la liste
revient dans l'ordre par défaut. Le nouveau cas « Sort by category » le vérifie.

---

[← précédent](2026-12-30-1548-read-the-parent-filter-like-the-category-filter.md) · [index](README.md) · [suivant →](2026-12-30-1550-search-the-catalog-whatever-the-way-a-letter-is-written.md)
