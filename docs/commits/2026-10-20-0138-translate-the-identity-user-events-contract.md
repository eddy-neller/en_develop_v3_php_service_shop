# Lire ce que l'autre service annonce

> `ab80034` · *Translate the identity user events contract*
> mardi 20 octobre 2026, 01:38 · 7 fichiers, +526 −0

## En bref

`service_identity` annonce qu'un compte est créé ou supprimé. Les deux services ne partagent **aucune classe** : seulement un format.

```json
{ "id": "…", "type": "identity.user.registered", "version": 1,
  "occurredAt": "…", "data": { "userAccountId": "…" } }
```

Ce commit écrit le traducteur. Il n'est pas encore branché.

## Fichier par fichier

### `UserIntegrationEvent.php` et ses trois enfants *(nouveaux)*

Une classe par type d'annonce. Seul l'identifiant du compte circule : ni nom, ni e-mail.

Un avertissement y est écrit : ne jamais en faire un `DomainEventInterface`. Messenger exigerait alors une **signature** faite avec le
secret de ce service, que l'autre n'a pas. Tous les messages seraient refusés, et supprimés de la file.

### `UserIntegrationEventSerializer.php` *(nouveau)* : la frontière

| Reçu | Résultat |
|---|---|
| type connu, version 1 | le message correspondant |
| type inconnu, ou version plus récente | `UnsupportedIntegrationEvent` : noté, puis accepté |
| texte invalide | une erreur |

La deuxième ligne laisse l'émetteur **avancer seul** : il peut publier un type nouveau sans attendre que ce service soit mis à jour.
Le contrôle de version passe avant celui du type. Dans l'autre ordre, on lirait une version 2 avec les règles de la version 1.

**La difficulté cachée : relire ses propres renvois.** Après un échec, Messenger remet le message dans la même file, dans **son**
format, avec le nombre d'essais. Les deux formats ont un en-tête `type`. La distinction se fait ainsi :

```php
return is_string($type) && class_exists($type);
```

Un renvoi porte un nom de classe ; une annonce porte `identity.user.registered`. Perdre le compteur d'essais aurait rendu les renvois
**infinis**.

## Les tests

| Cas | Ce qu'il prouve |
|---|---|
| les trois types | traduction complète |
| 12 textes abîmés | chacun est refusé |
| type inconnu, version 2 | accepté sans effet |
| **relire son propre renvoi** | le nombre d'essais survit |
| en-tête `type` de l'annonce | pas confondu avec un renvoi |

Ces textes sont le seul endroit de ce dépôt où le contrat est écrit. Rien ne vérifie en revanche que l'émetteur écrit bien la même
chose : l'écart est connu.

## Ce que ce commit laisse ouvert

Un texte invalide est **supprimé de la file** et arrête le worker. Le commentaire le décrit, avec seulement un extrait de 500
caractères dans l'erreur. C'est corrigé quatre jours plus tard par `1771aa2`.

---

[← précédent](2026-10-20-0050-split-messenger-events-by-provenance.md) · [index](README.md) · [suivant →](2026-10-20-0228-consume-the-user-events-queue.md)
