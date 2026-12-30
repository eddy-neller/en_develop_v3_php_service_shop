# Refuser l'accès à un client désactivé

> `9f28340` · *Deny /me operations to disabled customers*
> mardi 15 septembre 2026, 13:20 · 12 fichiers, +175 −8 · sur `main`

## En bref

Un administrateur pouvait désactiver un client. Celui-ci continuait d'utiliser son panier et ses adresses.

## Fichier par fichier

- `Customer.php` : `assertActive()` lève `CustomerDisabledException`.
- `DisplayMyCustomerQueryHandler.php` : l'appelle. **Toutes** les routes `/me` passent par là : un seul contrôle suffit.
- `api_platform.yaml` : l'exception devient un 403.

## À retenir

Le refus arrive avant l'enregistrement en cache. Et désactiver un client vide sa ligne de cache, sinon il resterait
actif jusqu'à son expiration. `DomainEventCacheTagsTest` vérifie ce second point.

---

[← précédent](2026-09-14-2316-remove-the-ping-endpoint.md) · [index](README.md) · [suivant →](2026-09-15-1518-version-the-images-used-by-api-tests.md)
