# Débloquer la boutique après une coupure silencieuse

> `6a0ca40` · *Unblock the user_events consumer after a silent bus cut*
> samedi 24 octobre 2026, 09:10 · 9 fichiers, +327 −21 · sur `main`

## En bref

Un bus arrêté refuse la connexion : on le voit tout de suite. Un câble débranché, lui, ne dit rien. Le programme attendait
une réponse qui ne viendrait plus, sans avertissement, même après le retour du bus.

## Fichier par fichier

- **`BoundedSqsTransportFactory.php`** *(nouveau)* : chaque demande est limitée à 30 secondes.
- **`BusOutageTolerantTransport.php`** : jette la demande ratée. Sinon la bibliothèque redonnait la même erreur sans
  jamais rien redemander. Et le bus n'est dit « revenu » qu'après une vraie réponse.

## À retenir

La file attend jusqu'à 20 secondes l'arrivée d'un message. Cette attente doit rester sous les 30 secondes, sinon une file
simplement vide passerait pour une panne.

---

[← précédent](2026-10-24-0746-plan-the-cache-purge-tolerance-when-a-dependency-is-down.md) · [index](README.md) · [suivant →](2026-10-24-0938-name-service-identity-instead-of-the-old-api.md)
