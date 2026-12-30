# Un message à la fois, pour ne plus en perdre

> `8f7e6e2` · *Receive one SQS message at a time on user_events*
> jeudi 17 décembre 2026, 12:01 · 4 fichiers, +101 −0

## En bref

Le contrôle d'autonomie envoie 30 annonces d'un coup. **Douze ont disparu**, sans une ligne de journal. Voici la mécanique :

```text
1. le worker reçoit 9 messages d'avance
2. il en traite un, puis se remet à zéro
3. cette remise à zéro rend les 8 autres à la file
4. il les reçoit de nouveau, en traite un, rend les 7 autres…
5. au-delà de 5 réceptions, SQS juge le message défectueux et l'écarte
```

Chaque élément se comporte normalement. C'est leur rencontre qui perd des messages, et seulement en rafale : au quotidien, la file n'en
contient qu'un.

## Fichier par fichier

### `config/packages/messenger.yaml`

```yaml
options:
  buffer_size: 1
```

Un message par réception : il n'y a plus rien à rendre. Le coût est d'une demande par message, négligeable ici.

L'autre solution aurait été d'augmenter les cinq réceptions autorisées. Elle n'aurait fait que déplacer le seuil : une rafale plus
grosse aurait produit la même perte.

### `UserEventsTransportBufferTest.php` *(nouveau)*

En test, la file est en mémoire et **ignore** cette option. Un test ordinaire ne verrait donc jamais qu'elle a disparu. Celui-ci lit
directement `messenger.yaml`, construit le vrai transport, puis vérifie qu'une remise à zéro ne rend **aucun** message.

### `AGENTS.md`, `docs/config/packages/messenger.md`

Le piège est décrit, et l'option rejoint la liste des choses à ne pas retirer.

## Mesuré

Avant : 18 messages arrivés sur 30. Après : 30 sur 30, et la file de rebut vide.

## La leçon

Cette perte ne laissait aucune trace, ni dans les journaux, ni dans la file d'échec du service. Seul un essai qui **compte** les
arrivées pouvait la voir.

---

[← précédent](2026-12-16-1723-size-the-upload-limits-on-the-largest-upload-and-answer-413.md) · [index](README.md) · [suivant →](2026-12-17-1400-measure-coverage-with-pcov-instead-of-xdebug.md)
