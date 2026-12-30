# Laisser passer une page de cent éléments

> `d0bfbf9` · *Size nginx and Varnish for Cache-Tags*
> vendredi 11 décembre 2026, 03:35 · 5 fichiers, +61 −17 · sur `main`

## Fichier par fichier

| Fichier | Changement |
|---|---|
| `docker/nginx/conf.d/default.conf` | 32 Ko pour les en-têtes, au lieu de 4 |
| `docker/varnish/Dockerfile` | 32 Ko par en-tête, au lieu de 8 ; réglé dans l'image, donc valable en production |
| `docker/varnish/conf/default.vcl` | retire `Cache-Tags` avant de répondre : seul Varnish en a besoin |

L'entrée correspondante quitte `docs/backlog.md`.

---

[← précédent](2026-12-11-0335-cap-itemsperpage-at-100-to-bound-cache-tags.md) · [index](README.md) · [suivant →](2026-12-11-0508-map-serializer-errors-to-400-instead-of-500.md)
