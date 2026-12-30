# Refuser un commit qui laisse du code sans test

> `1aeb3d2` · *Fail a commit when a line of src/ goes untested*
> mardi 15 décembre 2026, 20:13 · 12 fichiers, +554 −6 · sur `main`

## En bref

Chaque commit lance toute la suite et mesure la couverture. Une ligne de `src/` jamais exécutée par un test bloque le
commit.

## Fichier par fichier

- `bin/coverage`, `bin/coverage-check` *(nouveaux)* : mesurent, puis comparent.
- `coverage-baseline.json` *(nouveau)* : les 32 fichiers encore incomplets. Cette liste ne peut que **diminuer**.
- `docs/coverage.md` *(nouveau)* : les exceptions possibles et comment les écrire.

---

[← précédent](2026-12-15-1956-remove-the-unused-file-name-and-extension-from-fileinterface.md) · [index](README.md) · [suivant →](2026-12-15-2029-cover-the-whole-domain-with-its-own-tests.md)
