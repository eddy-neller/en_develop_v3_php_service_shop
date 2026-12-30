# Garder les messages illisibles au lieu de les perdre

> `1771aa2` · *Keep undecodable integration events in the failure transport*
> samedi 24 octobre 2026, 07:11 · 14 fichiers, +403 −93 · sur `main`

## En bref

| | Avant | Après |
|---|---|---|
| message au mauvais format | supprimé de la file, et le programme mourait | rangé dans `failed_user_events`, en entier |
| une fois le code corrigé | rien à rejouer | `messenger:failed:retry` le traite normalement |

## Fichier par fichier

- `UserIntegrationEventSerializer.php` : rend un `UndecodableIntegrationEvent` *(nouveau)* au lieu de lever une erreur.
- `RejectUndecodableIntegrationEventHandler.php` *(nouveau)* : relit le message ; toujours illisible, il le range en échec.

## Les tests

`IntegrationHandlersWiringTest` *(nouveau)* fabrique les handlers avec le vrai conteneur. Un type trop précis dans un
constructeur ne se voyait qu'à l'exécution.

---

[← précédent](2026-10-23-0333-keep-the-user-events-consumer-alive-while-the-bus-is-down.md) · [index](README.md) · [suivant →](2026-10-24-0711-keep-a-failed-replay-in-its-failure-transport.md)
