# Des serveurs réglés pour de gros en-têtes

> `d0bfbf9` · *Size nginx and Varnish for Cache-Tags*
> vendredi 11 décembre 2026, 03:35 · 5 fichiers, +61 −17

## En bref

`GET /api/shop/products?itemsPerPage=50` répondait **502**, alors que l'application avait bien répondu 200. L'en-tête `Cache-Tags`,
qui énumère chaque élément de la liste, ne passait pas :

```text
app (200) → nginx (4 Ko max)  → 502 dès 50 produits
          → Varnish (8 Ko max) → 503 à 100 catégories
```

Corriger nginx seul aurait déplacé la panne vers Varnish, donc vers la production seulement. Les deux sont réglés ensemble.

## Fichier par fichier

### `docker/nginx/conf.d/default.conf`

```nginx
fastcgi_buffer_size 32k;
fastcgi_buffers 16 16k;
```

Cent éléments font environ 8 Ko. La seconde ligne n'est pas décorative : nginx refuse de démarrer si le total est trop petit par
rapport à la première.

### `docker/varnish/Dockerfile`

Les limites passent à 32 et 64 Ko. Elles sont **dans l'image**, pas dans le fichier Compose : c'est l'image qui part en production.

### `docker/varnish/conf/default.vcl`

```vcl
unset resp.http.Cache-Tags;
```

L'en-tête est retiré avant l'envoi au client. Varnish vide son cache en lisant la copie qu'il **garde** : le visiteur n'a rien à faire
de 8 Ko d'adresses internes.

### `docs/backlog.md`, `docs/varnish_cache.md`

Le premier perd ce point, noté le 2 décembre. Le second explique le lien entre le plafond de cent éléments et ces tailles.

## Vérifié

À la main, le 10 décembre, à cent éléments : 200 par nginx, par Kong et par Varnish. **Aucun test automatique ne le surveille** : les
tests d'API passent directement par l'application, sans ces serveurs.

## La règle à retenir

Relever le plafond de `ccff75a` impose de relever ces trois réglages, celui de la passerelle compris.

---

[← précédent](2026-12-11-0335-cap-itemsperpage-at-100-to-bound-cache-tags.md) · [index](README.md) · [suivant →](2026-12-11-0508-map-serializer-errors-to-400-instead-of-500.md)
