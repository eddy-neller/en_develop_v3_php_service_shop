# Faire attendre la boutique quand le bus est coupé

> `8e991bc` · *Keep the user_events consumer alive while the bus is down*
> vendredi 23 octobre 2026, 03:33 · 7 fichiers, +460 −10 · sur `main`

## En bref

Quand la file SQS ne répondait pas, le programme qui l'écoute mourait. Supervisor le relançait, puis abandonnait au bout
de cinquante essais, soit une vingtaine de minutes. Le bus revenu, plus personne n'écoutait, jusqu'à une relance à la main.

## Fichier par fichier

- **`BusOutageTolerantTransport.php`** *(nouveau)* : enveloppe le transport. Bus injoignable : il note un avertissement,
  attend de 1 à 30 secondes, et rend « aucun message ». Toute autre erreur arrête encore le programme : elle ne se
  réglera pas toute seule.
- **`messenger-worker.conf`** : les commentaires de Supervisor suivent.

## À retenir

SQS livre ses messages par un générateur : rien n'est demandé tant qu'on ne le parcourt pas. Un `try` autour du seul
appel à `get()` n'attraperait donc rien. Il faut parcourir les messages **dans** le `try`.

---

[← précédent](2026-10-22-0925-pull-the-php-base-image-when-building-the-ci-image.md) · [index](README.md) · [suivant →](2026-10-24-0711-keep-undecodable-integration-events-in-the-failure-transport.md)
