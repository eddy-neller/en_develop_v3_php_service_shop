# Laisser le worker finir son message

> `e67a4b6` · *Let workers finish their message when stopped*
> vendredi 11 décembre 2026, 05:58 · 8 fichiers, +47 −14 · sur `main`

## En bref

Trois réglages se tiennent. S'il en manque un, le message est coupé.

| Réglage | Rôle |
|---|---|
| extension `pcntl` | PHP reçoit la demande d'arrêt, finit, puis sort |
| `stopwaitsecs=50` | Supervisor attend |
| `stop_grace_period: 60s` | Docker attend un peu plus |

Si le worker est quand même tué, son message est repris après 5 minutes au lieu d'une heure.

---

[← précédent](2026-12-11-0533-publish-dev-storage-ports-on-loopback-only.md) · [index](README.md) · [suivant →](2026-12-11-0632-wait-for-the-outbox-database-instead-of-dying.md)
