# Réparer les arguments de `make`

> `bcc3299` · *Stop declaring make variables as phony targets [skip ci]*
> lundi 14 décembre 2026, 13:27 · 1 fichier, +10 −10 · sur `main`

## Le changement : `Makefile`

La valeur donnée devenait un nom de cible, et `make` n'accepte pas les deux-points dans un nom de cible. Les variables
sont retirées des lignes `.PHONY`.

---

[← précédent](2026-12-14-1326-rename-the-image-public-url-parameter-to-public-url.md) · [index](README.md) · [suivant →](2026-12-15-1523-refactor-the-integration-events-into-an-identity-layout-skip.md)
