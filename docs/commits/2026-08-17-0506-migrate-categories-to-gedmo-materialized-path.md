# Confier l'arbre des catégories à Gedmo

> `2c09e38` · *Migrate categories to Gedmo materialized path*
> lundi 17 août 2026, 05:06 · 20 fichiers, +279 −127 · sur `main`

## En bref

Chaque catégorie stocke maintenant son **chemin** complet depuis la racine. Trouver toute une branche devient une seule
lecture.

## Fichier par fichier

- `CategoryDocument.php` : le document porte ce chemin, tenu à jour par Gedmo.
- `CategoryRepositoryInterface.php` : `isDescendantOf()` empêche de déplacer une catégorie sous sa propre descendante.
- `UpdateCategoryByAdminCommand.php` : `parentProvided` distingue deux demandes qui se ressemblent.

| Corps de la requête | Sens |
|---|---|
| pas de champ `parent` | ne pas déplacer |
| `"parent": null` | remettre à la racine |

---

[← précédent](2026-08-17-0354-remove-historical-monolith-references.md) · [index](README.md) · [suivant →](2026-08-18-0603-centralize-api-test-seeds-by-domain.md)
