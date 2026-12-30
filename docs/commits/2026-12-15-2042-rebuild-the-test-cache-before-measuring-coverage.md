# Reconstruire le cache avant de mesurer

> `93e6720` · *Rebuild the test cache before measuring coverage*
> mardi 15 décembre 2026, 20:42 · 2 fichiers, +18 −6 · sur `main`

## Le changement : `bin/coverage`

En test, Symfony ne surveille pas les fichiers. Après un changement de branche, l'ancien cache restait. `cache:clear`
remplace `cache:warmup`, qui le complétait sans le jeter.

---

[← précédent](2026-12-15-2030-cover-the-whole-presentation-layer.md) · [index](README.md) · [suivant →](2026-12-16-1420-document-why-the-cqrs-bus-interfaces-live-in-application.md)
