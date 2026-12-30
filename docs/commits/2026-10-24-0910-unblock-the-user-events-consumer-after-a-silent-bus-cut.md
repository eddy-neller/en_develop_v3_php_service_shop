# Repérer un bus qui se tait

> `6a0ca40` · *Unblock the user_events consumer after a silent bus cut*
> samedi 24 octobre 2026, 09:10 · 9 fichiers, +327 −21

## En bref

La veille, `8e991bc` avait appris au worker à attendre quand le bus **refuse** de répondre. Restait le pire cas : le bus ne dit **rien**.
Un câble débranché, un réseau coupé en deux.

```text
Avant   connexion « ouverte », aucune erreur, aucun message, même après le retour du bus
Après   30 s sans fin de réponse → panne → attente → reprise
```

Mesuré avant le correctif : dix minutes sans un seul avertissement, et un message resté dans la file après le retour du bus.

Trois causes se cachaient l'une derrière l'autre.

## Fichier par fichier

### `BoundedSqsTransportFactory.php` *(nouveau)* : cause n° 1, aucune limite de durée

Chaque demande est limitée à **30 secondes**. Pourquoi 30 : une réception normale attend déjà jusqu'à 20 secondes qu'un message
arrive. Une limite plus basse prendrait une file calme pour une panne.

PHP a bien une limite de 300 secondes, mais elle ne jouait pas : le transport regarde sa réponse par petites touches de 0,1 seconde, et
ce délai remplace l'autre.

En fournissant son propre client, on perd les trois nouveaux essais de la bibliothèque. Ils sont remis à l'identique.

### `BusOutageTolerantTransport.php` : causes n° 2 et n° 3

**Une erreur gardée en mémoire.** La bibliothèque retient la réception ratée et relance la même erreur à chaque lecture, **sans
rien redemander**. Le worker aurait attendu pour toujours un bus revenu. D'où `$this->reset()`, qui jette cette réception.

**Une fausse bonne nouvelle.** Une réception en cours répond « aucun message », comme une file vide. On croyait le bus revenu, et
l'attente repartait à une seconde à chaque essai. La preuve demandée est maintenant `getMessageCount()`, qui attend une vraie réponse.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testEverySqsRequestIsBoundedInTime` | les deux types de demandes ont leur limite |
| `testAPendingReceiveIsNotTakenForTheBusComingBack` | cause n° 3 |
| `testTheAttemptAfterAnOutageSendsANewReceive` | cause n° 2, avec la vraie bibliothèque |
| `SqsTransportFactoryWiringTest` | le remplacement est bien branché |

## Mesuré après

Coupure de 2 min 30 : premier avertissement à 17 s, reprise une seconde après le retour, message traité en 3 secondes. La recette est
dans `docs/integration_events.md`.

## À ne pas changer sans réfléchir

Allonger l'attente de la file oblige à relever cette limite de 30 secondes.

---

[← précédent](2026-10-24-0746-plan-the-cache-purge-tolerance-when-a-dependency-is-down.md) · [index](README.md) · [suivant →](2026-10-24-0938-name-service-identity-instead-of-the-old-api.md)
