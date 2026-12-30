# Déplacer le catalogue dans le service boutique

> `af128a8` · *Extraction du bounded context Shop en service autonome*
> mercredi 12 août 2026, 03:42 · 250 fichiers, +32035 −3316 · sur `main`

## En bref

Les catégories et les produits quittent l'ancienne application. Le code métier reste le même ; ce qui change, c'est le
rangement des données, de PostgreSQL à MongoDB.

## Ce que ça change

- Les couches sont posées : `Domain` (les règles), `Application` (les cas d'usage), `Infrastructure` (la base, le
  cache), `Presentation` (l'API).
- Les outils arrivent avec : PHPStan, PHP-CS-Fixer, Rector, PHPUnit, et un `Makefile` complet.
- Les tests d'API écrivent dans une base à eux, `service_shop_test`.

## À retenir

Le métier ne connaît que des interfaces (`ProductRepositoryInterface`). C'est ce qui permet de changer de base sans
toucher aux règles.

---

[← précédent](2026-08-10-1907-initial-commit.md) · [index](README.md) · [suivant →](2026-08-13-0558-publish-catalog-domain-events-through-a-mongodb-outbox.md)
