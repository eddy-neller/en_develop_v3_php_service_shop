# Déplacer la liste des tris permis

> `d08b8b9` · *Move list SORT_FIELDS from repository ports to their queries*
> lundi 26 octobre 2026, 16:55 · 14 fichiers, +31 −30 · sur `main`

## En bref

L'API lisait la liste des champs triables sur l'interface du dépôt de données. Elle n'a pas à la connaître.

## Le changement

`SORT_FIELDS` vit maintenant sur la requête elle-même (`DisplayListProductQuery`…). C'est le bon endroit : cette liste
décrit ce que la requête accepte.

---

[← précédent](2026-10-26-0709-fix-the-stale-browser-cache-duration-in-the-documentation.md) · [index](README.md) · [suivant →](2026-10-26-1655-enforce-the-clean-architecture-dependency-rule-with-phpat.md)
