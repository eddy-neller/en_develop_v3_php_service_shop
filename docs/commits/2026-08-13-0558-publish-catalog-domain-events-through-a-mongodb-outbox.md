# Publier les faits du catalogue sans en perdre

> `0bb0b94` · *Publish catalog domain events through a MongoDB outbox, worker and query cache*
> jeudi 13 août 2026, 05:58 · 122 fichiers, +4838 −695 · sur `main`

## En bref

Un produit est créé : il faut l'enregistrer **et** prévenir le reste du code. Fait en deux temps, l'un peut réussir et
l'autre échouer. La réponse est la boîte d'envoi (*outbox*) : le fait est écrit dans la même transaction que le
produit, puis un worker le lit et le traite.

## Fichier par fichier

- **Les agrégats** enregistrent douze faits (`ProductCreatedEvent`…).
- **`MongoDomainEventBus`** les écrit dans la boîte d'envoi.
- **Le transport `mongodb-outbox://`**, écrit à la main, laisse le worker prendre un message à la fois.
- **`CacheInvalidationMiddleware`** vide le cache Redis après l'enregistrement, et avant la réponse.

## À retenir

Avec MongoDB, une écriture directe par le pilote (`insertOne()`) n'entre **pas** dans la transaction en cours. Le fait
survivrait à un produit annulé, sans la moindre erreur. D'où `persist()`, et `DomainEventOutboxTest`, le seul test qui
s'en apercevrait.

---

[← précédent](2026-08-12-0342-extraction-du-bounded-context-shop-en-service-autonome.md) · [index](README.md) · [suivant →](2026-08-13-1759-add-domain-cqrs-and-state-test-coverage-guards.md)
