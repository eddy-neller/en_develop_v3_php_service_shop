# Un RabbitMQ pour le travail différé du service

> `12fb6b8` · *Add an internal RabbitMQ broker to service_shop*
> mercredi 16 septembre 2026, 12:59 · 15 fichiers, +364 −39

## En bref

Le service avait déjà une file : l'outbox, dans MongoDB, pour ses événements. Il en reçoit une seconde, pour le **travail à faire plus
tard** (envoyer un e-mail, par exemple). C'est un RabbitMQ à lui, sur le modèle de `service_identity`.

Aucun message n'y passe encore. C'est de la préparation, assumée comme telle.

| File | Support | Pour quoi |
|---|---|---|
| `domain_events` | MongoDB | ce qui doit être enregistré **avec** le changement |
| `async` *(nouveau)* | RabbitMQ | ce qui peut attendre |

L'outbox ne peut pas être remplacée par RabbitMQ : un message y serait envoyé en dehors de la transaction, donc parfois pour un
changement annulé.

## Fichier par fichier

### `config/packages/messenger.yaml`

Le transport `async` réessaie six fois, de 30 secondes à 15 minutes. Ses échecs vont dans `failed_async`, **dans MongoDB** : si le
problème est RabbitMQ lui-même, on ne veut pas y ranger la trace de l'échec.

### `docker-compose.yaml`, `docker/rabbitmq/` *(nouveau)*

- Le serveur reste sur le réseau privé. Aucun autre service ne peut le joindre : il n'est **pas** un moyen de communiquer entre eux.
- Son espace s'appelle `en_shop_shop`, pas `/` : ce dernier devrait être encodé dans l'adresse.
- Aucun mot de passe dans `rabbitmq.conf`. Les variables d'environnement l'emportent de toute façon ; l'écrire ici n'aurait fait que
  l'enregistrer en clair dans Git.

### `messenger-worker.conf`

Un processus de plus lit cette file. Le fichier est **copié dans l'image** : le modifier demande de la reconstruire.

### `.env.test`

En test, la file est en mémoire.

### `docs/config/packages/messenger.md` *(nouveau)*

Chaque réglage, avec sa raison. Il explique par exemple pourquoi l'ordre des étapes compte : vider le cache doit entourer la
transaction pour s'exécuter après elle.

## Ce qu'il faut savoir

`app` et `worker` attendent maintenant RabbitMQ pour démarrer. Une file vide a donc tout de même un coût. La question s'est reposée
depuis, et le choix a été de la garder.

---

[← précédent](2026-09-15-1707-test-every-product-image-upload-case.md) · [index](README.md) · [suivant →](2026-09-16-1259-move-the-stripe-client-to-service-shop.md)
