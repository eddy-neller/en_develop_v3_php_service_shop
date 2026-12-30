# Limiter une page à cent éléments

> `ccff75a` · *Cap itemsPerPage at 100 to bound Cache-Tags*
> vendredi 11 décembre 2026, 03:35 · 2 fichiers, +68 −2 · sur `main`

## En bref

Chaque réponse porte un en-tête `Cache-Tags`, qui cite tous les éléments servis, à raison d'environ 80 octets chacun. Plus
la page est longue, plus il grossit, jusqu'à être refusé en route.

## Le changement : `Pagination.php`

Au-delà de 100, on sert 100, sans erreur. Ni les fronts ni l'administration ne demandent plus.

---

[← précédent](2026-12-02-0749-tie-the-no-output-dto-decision-to-api-platforms-dto-as-a.md) · [index](README.md) · [suivant →](2026-12-11-0335-size-nginx-and-varnish-for-cache-tags.md)
