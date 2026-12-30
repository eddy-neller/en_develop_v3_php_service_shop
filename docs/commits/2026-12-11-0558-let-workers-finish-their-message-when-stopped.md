# Laisser le worker finir son message

> `e67a4b6` · *Let workers finish their message when stopped*
> vendredi 11 décembre 2026, 05:58 · 8 fichiers, +47 −14

## En bref

À chaque déploiement, le worker reçoit l'ordre de s'arrêter. Il devrait finir son message puis partir. Il **mourait sur place**, et le
message restait réservé à son nom pendant une heure.

Trois réglages se tiennent, et un seul manquant suffisait à tout casser :

| Maillon | Avant | Après |
|---|---|---|
| PHP entend-il l'ordre d'arrêt ? | non, `pcntl` absent | oui |
| Supervisor attend | 3 600 s | 50 s |
| Docker attend | 10 s (défaut) | 60 s |

Supervisor promettait une heure, mais Docker tuait tout au bout de dix secondes.

## Fichier par fichier

### `docker/app/Dockerfile`

L'extension `pcntl` est installée. Sans elle, Messenger ne voit pas le signal ; aucune erreur ne le dit.

### `docker-compose.yaml` et `messenger-worker.conf`

60 secondes pour Docker, 50 pour Supervisor. L'ordre compte : c'est Supervisor qui doit renoncer **le premier**, proprement. Et 50
couvre l'attente la plus longue d'un appel au bus, 30 secondes.

### `messenger.yaml`

`redeliver_timeout` passe de 3 600 à **300**. C'est le délai avant qu'un autre worker reprenne un message abandonné. Il sert quand
l'arrêt est vraiment brutal : machine perdue, mémoire épuisée. Il doit seulement dépasser le plus long traitement ; ici, écrire une
ligne de journal.

### Les documentations

Quatre fichiers citaient l'ancienne valeur d'une heure. Ils sont alignés, et `docker_compose_architecture.md` explique les trois
réglages ensemble.

## Les tests

Aucun test automatique ne couvre ces réglages dans ce commit : ils ne se voient qu'en arrêtant un vrai conteneur. C'est le rôle du
contrôle de messagerie de la pile.

## À savoir pour la suite

Le jour où un traitement dépassera cinq minutes, il faudra relever ce délai. Sinon, un second worker recommencerait le travail pendant
que le premier le finit.

---

[← précédent](2026-12-11-0533-publish-dev-storage-ports-on-loopback-only.md) · [index](README.md) · [suivant →](2026-12-11-0632-wait-for-the-outbox-database-instead-of-dying.md)
