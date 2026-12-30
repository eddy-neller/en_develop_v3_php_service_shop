# RabbitMQ éteint n'arrête plus le worker

> `2d500a4` · *Keep the async consumer alive through a broker outage*
> vendredi 11 décembre 2026, 07:53 · 7 fichiers, +495 −25

## En bref

Après le bus et la base, il restait RabbitMQ. Le même contrôle montrait la même panne : le worker `async` abandonné au bout d'environ
quatre minutes, et toujours arrêté 90 secondes après le retour du serveur.

Aucun message n'emprunte encore cette file. Mais le premier qu'on y mettrait aurait hérité d'un worker fragile, sans que personne ne
fasse le lien.

## Fichier par fichier

### `BrokerOutageTolerantTransport.php` *(nouveau)*

Même principe, avec trois particularités :

- **Reconnaître la panne.** RabbitMQ emballe son erreur dans une autre. Le code remonte donc toute la chaîne des causes à la recherche
  d'une `AMQPConnectionException`.
- **Le générateur**, comme pour SQS : la lecture n'a lieu qu'en parcourant le résultat, d'où `iterator_to_array()` dans le `try`.
- **Deux portes d'entrée.** La commande avec `--queues` passe par `getFromQueues()`, pas par `get()`. Les deux sont protégées.

Rien à remettre à zéro : avant chaque lecture, la connexion abandonne d'elle-même un canal coupé.

**Une limite, écrite dans le fichier.** RabbitMQ refuse un mauvais mot de passe avec la **même** erreur qu'une panne. Une mauvaise
configuration fait donc attendre au lieu de tuer, contrairement à MongoDB. Chaque essai laisse un avertissement, ce qui évite le
silence complet.

### `docs/config/packages/messenger.md`

La section « à traiter plus tard », écrite le matin même, est remplacée par l'explication du fonctionnement.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| connexion impossible, connexion coupée | on attend |
| `testItProtectsTheReceptionFromNamedQueuesToo` | la seconde porte aussi |
| file absente, message illisible | l'erreur remonte : c'est le témoin |
| capacités, branchement | rien n'est perdu, et l'emballage est en place |

## Mesuré

RabbitMQ arrêté 300 secondes : le worker est resté en marche et a repris après 15 essais.

---

[← précédent](2026-12-11-0709-record-the-measured-async-consumer-outage.md) · [index](README.md) · [suivant →](2026-12-14-0910-store-product-images-in-a-per-service-s3-bucket.md)
