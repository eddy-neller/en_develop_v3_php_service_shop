# Cacher les bases au reste du réseau

> `6acb63f` · *Publish dev storage ports on loopback only*
> vendredi 11 décembre 2026, 05:33 · 2 fichiers, +13 −5 · sur `main`

## En bref

MongoDB, Redis et RabbitMQ publiaient leur port sur toute la machine. Un conteneur d'Identity pouvait donc les joindre, en
passant par l'hôte.

## Le changement : `docker-compose.override.yaml`

Les ports n'écoutent plus que sur `127.0.0.1`. Seul nginx reste ouvert.

---

[← précédent](2026-12-11-0508-map-serializer-errors-to-400-instead-of-500.md) · [index](README.md) · [suivant →](2026-12-11-0558-let-workers-finish-their-message-when-stopped.md)
