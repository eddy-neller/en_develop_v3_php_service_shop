# Chercher un produit par son titre

> `578cbe2` · *Search the products and shop categories by title*
> jeudi 24 décembre 2026, 21:37 · 14 fichiers, +182 −6 · sur `main`

## En bref

`?q=etui` trouve « Étui », sans tenir compte des majuscules ni des accents.

## Le changement : `TitleSearch.php` *(nouveau)*

MongoDB ne sait pas ignorer les accents dans ce type de recherche. Chaque lettre devient donc la liste de ses variantes :
`e` cherche `[eèéêë]`.

Dans `MongoProductRepository.php`, la recherche s'**ajoute** au filtre `title`. Écrite plus simplement, elle l'aurait
remplacé.

---

[← précédent](2026-12-24-1522-point-the-ci-image-to-the-en-develop-v3-group.md) · [index](README.md) · [suivant →](2026-12-25-1907-search-every-text-of-the-catalogue.md)
