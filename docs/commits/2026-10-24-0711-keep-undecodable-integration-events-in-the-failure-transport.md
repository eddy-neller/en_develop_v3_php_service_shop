# Un message illisible n'est plus perdu

> `1771aa2` · *Keep undecodable integration events in the failure transport*
> samedi 24 octobre 2026, 07:11 · 14 fichiers, +403 −93

## En bref

Un message au format inattendu provoquait une erreur **pendant la lecture**. L'enchaînement était le pire possible :

```text
Avant   lecture → erreur → SQS supprime le message → le worker s'arrête → perdu
Après   lecture → UndecodableIntegrationEvent → refus du handler → failed_user_events
```

L'idée centrale : la file d'échec ne reçoit que les échecs des **réactions**. Pour qu'un message illisible y arrive, il faut donc en
faire un message ordinaire, que sa réaction refuse.

## Fichier par fichier

### `UndecodableIntegrationEvent.php` *(nouveau)*

Il porte le texte **complet** et la raison du refus. Avant, il ne restait que 500 caractères dans une erreur.

### `UserIntegrationEventSerializer.php`

La lecture stricte est inchangée, mais son erreur est rattrapée au dernier moment :

```php
try {
    return $this->envelope($this->messageOf($body));
} catch (MessageDecodingFailedException $exception) {
    return $this->envelope(new UndecodableIntegrationEvent($body, $exception->getMessage()));
}
```

Un renvoi écrit par **ce** service et devenu illisible continue de lever. L'émetteur n'y est pour rien : c'est un bug d'ici, il doit
faire du bruit.

### `RejectUndecodableIntegrationEventHandler.php` *(nouveau)*

Il refuse avec une erreur « inutile de réessayer », ce qui envoie directement en file d'échec.

Mais il **relit d'abord le texte**. C'est l'idée maligne : le plus souvent, c'est notre lecture qui est trop stricte. Une fois
corrigée, `messenger:failed:retry` suffit, et l'événement est traité comme s'il venait d'arriver.

Son paramètre est typé `SerializerInterface`, pas la classe précise. Symfony emballe ce service dans un autre, qui vérifie les
signatures. Avec la classe précise, l'erreur n'apparaissait **qu'à l'exécution**, et Messenger la prenait pour un échec ordinaire.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| texte complet conservé | au-delà des 500 caractères d'avant |
| `testItDispatchesTheFactOnceTheBodyReadsAgain` | la reprise après correction fonctionne |
| `testAnUnreadableOwnRedeliveryStillFails` | nos propres bugs restent bruyants |
| `IntegrationHandlersWiringTest` *(nouvelle suite)* | chaque réaction se construit avec le **vrai** conteneur |

Le dernier vient de l'expérience : les tests ordinaires fabriquent les objets à la main, et ne pouvaient pas voir l'emballage. Il
trouve lui-même les réactions, donc une nouvelle sera couverte sans y penser.

## Ce qui n'a pas changé

Un type inconnu est toujours accepté sans effet. Seul un message **abîmé** est mis de côté.

---

[← précédent](2026-10-23-0333-keep-the-user-events-consumer-alive-while-the-bus-is-down.md) · [index](README.md) · [suivant →](2026-10-24-0711-keep-a-failed-replay-in-its-failure-transport.md)
