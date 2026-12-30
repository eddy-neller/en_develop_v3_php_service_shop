# Vérifier automatiquement qui dépend de qui

> `f17ec4c` · *Enforce the Clean Architecture dependency rule with PHPat*
> lundi 26 octobre 2026, 16:55 · 9 fichiers, +285 −2 · sur `main`

## En bref

Le métier ne doit rien connaître de la base ni de Symfony. Huit règles, dans `tests/Architecture/DependencyRule.php`
*(nouveau)*, le vérifient à chaque `make stan`, donc à chaque commit.

## À retenir

- Deux exceptions, étroites : les handlers du bus, et la lecture des noms de rôles.
- L'outil (PHPat) ne voit pas les classes de l'extension MongoDB. Le skill `regle-dependance` les cherche à part.

---

[← précédent](2026-10-26-1655-move-list-sort-fields-from-repository-ports-to-their-queries.md) · [index](README.md) · [suivant →](2026-10-26-1807-rename-the-two-public-setters-of-customer-and-cartline.md)
