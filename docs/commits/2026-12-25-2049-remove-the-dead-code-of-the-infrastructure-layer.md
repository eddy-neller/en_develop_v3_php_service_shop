# Retirer le code mort de l'infrastructure

> `9ff2716` · *Remove the dead code of the Infrastructure layer*
> vendredi 25 décembre 2026, 20:49 · 6 fichiers, +3 −64 · sur `main`

## Le changement

- `MultipartDecoder` existait en double.
- `delete()` sur les clients : on ne supprime jamais un client, on le désactive.
- Deux vérifications qui ne pouvaient pas échouer.

---

[← précédent](2026-12-25-2026-ignore-the-local-gstack-files.md) · [index](README.md) · [suivant →](2026-12-25-2049-cover-the-whole-infrastructure-layer.md)
