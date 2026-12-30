# Un compte créé donne enfin un client

> `bf683eb` · *Consume the user events queue*
> mardi 20 octobre 2026, 02:28 · 19 fichiers, +1083 −16

## En bref

Depuis la séparation des services en août, un compte créé n'avait **plus de client** dans la boutique. Ce commit branche la moitié
« réception » du remède.

```text
SNS → file SQS « shop-user-events »
        → traducteur → réaction → commande du shop → note dans l'inbox
```

L'autre moitié, la publication, arrivera deux jours plus tard dans `service_identity`.

## Fichier par fichier

### `ProvisionCustomerOnUserCreatedHandler.php` *(nouveau)*

```php
if ($this->ledger->hasProcessed($event->eventId, self::class)) { return; }
$this->commandBus->dispatch(new ProvisionCustomerForAccountCommand($event->userAccountId));
$this->ledger->markProcessedAndFlush($event->eventId, self::class, ProcessedEventSource::Bus);
```

Elle **traduit, sans décider**. Trois choses à ne pas « améliorer » :

- **Pas de transaction autour.** Le cas d'usage ouvre la sienne. Une seconde autour ferait perdre l'atomicité, sans erreur.
- **Noter après l'effet.** Avant, un arrêt entre les deux perdrait le client pour toujours. Après, il ne provoque qu'un essai de plus,
  sans danger.
- **Pas de `sign: true`.** L'autre service n'a pas notre secret.

### `DisableCustomerOnUserDeletedHandler.php` *(nouveau)*

Le client est désactivé, jamais supprimé : son historique doit survivre. Et l'ordre d'arrivée n'est pas garanti. Si la suppression
arrive avant la création, elle laisse une marque que la création respectera.

### `LogUnsupportedIntegrationEventHandler.php` *(nouveau)*

Il note en avertissement ce que ce service ne sait pas lire.

### `messenger.yaml`

- `auto_setup=false` : la file appartient à l'infrastructure. La créer d'ici demanderait des droits inutiles.
- Les échecs vont dans une file **locale**. Renvoyés dans SQS, ils seraient relus en boucle.
- Attente maximale de 5 minutes : au-delà de 15, SQS plafonnerait **sans le dire**.

### `docker-compose.override.yaml`

Seul le worker rejoint le réseau du bus. `default` est listé à côté, car déclarer un réseau **remplace** celui par défaut : sans cette
ligne, il perdait MongoDB.

### `.env.test`

La file est en mémoire. Aucun test n'a besoin du bus.

## Les tests

Ils vérifient la traduction, l'événement déjà traité, **la note posée après l'effet**, et qu'un échec ne note rien.

Le message de commit rapporte aussi une vérification réelle : création, doublon écarté, suppression avant création, type inconnu, texte
invalide, et bus éteint avec `/health` à 200.

## Ce qui reste fragile à ce stade

Bus éteint, le worker insiste une cinquantaine de fois puis abandonne : il faut le relancer à la main. C'est repris dans un commit
suivant.

---

[← précédent](2026-10-20-0138-translate-the-identity-user-events-contract.md) · [index](README.md) · [suivant →](2026-10-21-0825-document-what-this-service-tolerates-from-the-publisher.md)
