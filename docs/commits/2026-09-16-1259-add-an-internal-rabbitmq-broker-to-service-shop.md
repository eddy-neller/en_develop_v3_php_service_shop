# Ajouter un RabbitMQ interne à la boutique

> `12fb6b8` · *Add an internal RabbitMQ broker to service_shop*
> mercredi 16 septembre 2026, 12:59 · 15 fichiers, +364 −39 · sur `main`

## En bref

Il servira aux traitements de fond propres à la boutique. Les autres services n'y ont pas accès.

## Le changement

- `messenger.yaml` : un transport `async` et sa file d'échec.
- Un processus de plus dans le worker.
- `docs/config/packages/messenger.md` *(nouveau)* : explique chaque réglage.

---

[← précédent](2026-09-15-1707-test-every-product-image-upload-case.md) · [index](README.md) · [suivant →](2026-09-16-1259-move-the-stripe-client-to-service-shop.md)
