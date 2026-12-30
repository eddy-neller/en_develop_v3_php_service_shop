# Annoncer les changements du catalogue sans en perdre

> `0bb0b94` · *Publish catalog domain events through a MongoDB outbox, worker and query cache*
> jeudi 13 août 2026, 05:58 · 122 fichiers, +4838 −695

## En bref

Quand un produit change, d'autres choses doivent suivre : vider le cache, demain prévenir un autre service. Le catalogue publie donc
des **événements**. Pour n'en perdre aucun, il les écrit en base avec le produit : c'est l'outbox, déjà en place côté identité.

La même recette ne pouvait pas être copiée, et c'est tout l'intérêt de ce commit :

```text
PostgreSQL   un INSERT émis à côté rejoint la transaction ouverte      → gratuit
MongoDB      la transaction appartient au flush de Doctrine            → il faut y entrer
```

Une écriture directe (`insertOne`) s'enregistrerait seule. Si le produit était annulé, son événement resterait, **sans aucune
erreur**.

## Fichier par fichier

### `DomainEventOutbox.php` *(nouveau)*

La seule classe qui connaisse la base. Elle a deux écritures, et la différence entre elles est l'essentiel :

| Méthode | Écrit quand | Sert à |
|---|---|---|
| `enqueue()` | avec le produit | le cas normal |
| `enqueueAndFlush()` | tout de suite | les reprises, hors de toute transaction |

`claim()` réserve un message par une opération **atomique** (`findOneAndUpdate`) : deux workers ne peuvent pas prendre le même. Un
message réservé depuis trop longtemps redevient disponible, ce qui rattrape un worker mort.

### `MongoOutboxTransport.php` *(nouveau)*

Il fait passer cette collection pour une file Messenger ordinaire. Il est écrit à la main, et sait lister son contenu, pour que
`messenger:failed:show` fonctionne.

### `Product.php`, `Category.php`

Ils enregistrent leurs événements. Un changement de titre **et** de prix en produit deux : ce sont deux décisions.

`Category::delete()` refuse désormais une catégorie qui a des produits ou des enfants (409). La suppression en cascade, écrite la
veille, disparaît : trop dangereuse pour un simple clic.

### `CacheInvalidationMiddleware.php`, `QueryCacheMiddleware.php`

Le cache arrive **avec** ce qui le vide, jamais séparément. Il est vidé après l'enregistrement et avant la réponse : confié au worker,
l'administrateur aurait relu son ancienne valeur. Tout changement vide les deux listes, car un produit affiche sa catégorie et une
catégorie compte ses produits.

### `ProductImageStorageInterface.php` et son validateur

Le repository écrivait lui-même l'image sur le disque : le produit changeait sans le savoir, donc sans événement. C'est maintenant le
cas d'usage qui range le fichier, met à jour le produit, et **efface le nouveau fichier si l'enregistrement échoue**.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testARollbackTakesTheEventsWithIt` | produit annulé, événement annulé |
| `testAClaimedMessageIsNotHandedOutASecondTime` | pas de double distribution |
| `testAMessageAbandonedByItsWorkerIsHandedOutAgain` | un worker mort ne perd rien |

Le message de commit indique qu'en remplaçant `persist()` par `insertOne()`, les deux tests d'annulation rougissent, **et rien
d'autre**. Eux seuls gardent cette propriété.

## Corrigé en chemin

`GET /health` répondait 500 sans en-tête de langue.

## Ce qui n'est pas encore là

Aucun registre des événements déjà traités : la seule réaction est une ligne de journal, qu'on peut écrire deux fois.

---

[← précédent](2026-08-12-0342-extraction-du-bounded-context-shop-en-service-autonome.md) · [index](README.md) · [suivant →](2026-08-13-1759-add-domain-cqrs-and-state-test-coverage-guards.md)
