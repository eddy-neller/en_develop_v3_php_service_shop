# Vérifier, agir, noter : écrit une seule fois

> `a3f3ed9` · *Add once() to the inbox and use it in the bus handlers*
> jeudi 17 décembre 2026, 15:02 · 10 fichiers, +178 −85

## En bref

Chaque réaction à une annonce répétait trois lignes : *déjà fait ? → agir → noter*. Inverser les deux dernières aurait perdu des
événements, sans erreur. Une règle aussi importante ne devrait pas être recopiée. Elle tient maintenant dans une méthode :

```php
$this->ledger->once(
    $event->eventId,
    self::class,
    ProcessedEventSource::Bus,
    fn () => $this->commandBus->dispatch(new ProvisionCustomerForAccountCommand($event->userAccountId)),
);
```

La réaction ne fournit que l'action. Elle ne **peut** plus se tromper d'ordre.

## Fichier par fichier

### `ProcessedEventLedger.php`

`once()` enchaîne `hasProcessed()`, l'action, puis `markProcessedAndFlush()`. Si l'action échoue, rien n'est noté et l'erreur remonte
telle quelle : le message sera rejoué.

### `ProcessedEventLedgerInterface.php`

L'idée est résumée en trois phrases, pour qui découvre : les messages peuvent arriver en double ; l'inbox écarte ceux déjà traités ;
si un doublon passe quand même, le cas d'usage et une contrainte d'unicité le rendent sans danger.

Les deux méthodes de marquage restent, pour le cas où une réaction tient elle-même sa transaction.

### Les deux réactions

Elles passent de trois instructions à une. Leur comportement ne change pas.

## Les tests

La vérification de l'ordre **déménage** : elle était répétée dans chaque réaction, avec des objets simulés. Elle est maintenant faite
une fois, contre une vraie base.

| Test | Ce qu'il prouve |
|---|---|
| `testOnceMarksTheEventAfterTheEffect` | pendant l'action, rien n'est encore noté |
| `testOnceRunsTheEffectOncePerHandler` | une fois par réaction, pas une fois par événement |
| `testOnceMarksNothingWhenTheEffectFails` | l'erreur remonte, rien n'est noté |

Les tests des réactions vérifient seulement qu'elles **laissent passer** une erreur : l'avaler ferait noter un travail non fait.

## Ce qui n'a pas changé

La garantie est la même : au moins une fois, doublons écartés. Le code est plus sûr à modifier, pas plus fort.

---

[← précédent](2026-12-17-1400-measure-coverage-with-pcov-instead-of-xdebug.md) · [index](README.md) · [suivant →](2026-12-17-1816-move-the-messenger-routing-above-the-transports.md)
