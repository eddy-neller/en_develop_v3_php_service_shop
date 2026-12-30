# Lire le filtre « parent » comme le filtre « catégorie »

> `7f0918e` · *Read the parent filter like the category filter*
> mercredi 30 décembre 2026, 15:48 · 6 fichiers, +43 −36 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## En bref

Une catégorie se désigne par son identifiant ou par l'adresse que rend l'API
(`/api/shop/categories/<uuid>`). La liste des **produits** acceptait les deux. Celle des **catégories**,
non :

| `?parent=…` | Avant | Après |
|---|---|---|
| identifiant en minuscules | trouvé | trouvé |
| identifiant en majuscules | aucune catégorie | trouvé |
| adresse de l'API | filtre ignoré, **toutes** les catégories | trouvé |

## Fichier par fichier

### `src/Infrastructure/Persistence/Mongo/Catalog/CategoryIdFilter.php` *(nouveau)*

La lecture du filtre des produits, sortie de son repository et raccourcie : `parse_url()` isole le chemin,
`basename()` en prend la fin, et `CategoryId` vérifie l'identifiant et le met en minuscules. Rien de lisible
donne `null`, donc un filtre ignoré.

### `MongoCategoryRepository.php` et `MongoProductRepository.php`

Tous deux l'appellent. Le second perd sa méthode privée de 25 lignes.

### `docs/…/CategoryResource.md`, `docs/…/ProductResource.md`

« UUID ou IRI », pour les deux filtres.

## Les tests

La même liste attendue pour les trois écritures : identifiant, majuscules, adresse.

---

[← précédent](2026-12-30-1541-answer-one-message-for-an-empty-field-of-the-catalog.md) · [index](README.md) · [suivant →](2026-12-30-1549-remove-the-product-sort-by-category-title.md)
