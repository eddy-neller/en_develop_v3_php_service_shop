# Noter ce qu'il reste à faire pour la purge du cache

> `1b7d471` · *Plan the cache purge tolerance when a dependency is down*
> samedi 24 octobre 2026, 07:46 · 1 fichier, +14 −0 · sur `main`

## Le changement

Que se passe-t-il si Redis ou Varnish est arrêté pendant une écriture ? Personne ne l'a mesuré. `docs/query_cache.md` le dit
et donne la marche à suivre : mesurer, puis décider.

---

[← précédent](2026-10-24-0711-keep-a-failed-replay-in-its-failure-transport.md) · [index](README.md) · [suivant →](2026-10-24-0910-unblock-the-user-events-consumer-after-a-silent-bus-cut.md)
