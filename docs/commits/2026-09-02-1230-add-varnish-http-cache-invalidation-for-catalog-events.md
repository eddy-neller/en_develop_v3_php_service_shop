# Mettre Varnish devant le catalogue

> `02e06f2` · *Add Varnish HTTP cache invalidation for catalog events*
> mercredi 2 septembre 2026, 12:30 · 21 fichiers, +519 −98 · sur `main`

## En bref

Varnish garde les réponses publiques. Quand un produit change, la commande lui demande d'oublier les pages concernées
(un « BAN »).

```text
lecture   client → Varnish (page gardée) → fin
écriture  base enregistrée → BAN → la prochaine lecture repasse par PHP
```

## Fichier par fichier

- `docker/varnish/conf/default.vcl` *(nouveau)* : une requête avec un jeton ou un cookie n'est jamais gardée.
- `CatalogHttpCacheTags.php` *(nouveau)* : dit quelles pages un fait rend périmées.
- `CacheInvalidationMiddleware.php` : envoie le BAN **après** l'enregistrement.

En développement, le trafic contourne Varnish, pour que le profiler Symfony décrive la vraie requête.

---

[← précédent](2026-08-19-1853-separate-scalable-web-and-worker-workloads.md) · [index](README.md) · [suivant →](2026-09-14-1818-share-symfony-locks-across-replicas-via-redis.md)
