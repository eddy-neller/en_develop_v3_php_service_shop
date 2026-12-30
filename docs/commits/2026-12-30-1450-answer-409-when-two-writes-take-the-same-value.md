# Répondre 409 quand deux écritures prennent la même valeur

> `eea8eef` · *Answer 409 when two writes take the same value*
> mercredi 30 décembre 2026, 14:50 · 6 fichiers, +214 −8 · sur `main`

## En bref

Avant de créer une catégorie, le cas d'usage vérifie que le titre est libre. Avec deux requêtes au même
instant, **les deux** posent la question avant que l'une ait écrit, et les deux obtiennent « libre ». C'est
l'index unique de la base qui arrête la seconde, et son refus ressortait en **500**.

Un second cas, sans simultanéité : « Éclair » et « eclair » sont deux titres différents, donc le contrôle
passe. Mais ils donnent le même slug, qui est unique aussi. Le second répondait **toujours** 500.

```text
requête A : titre libre ? oui ─ écrit ─────────→ 201
requête B : titre libre ? oui ────── écrit ─→ index unique → avant 500, après 409
```

## Fichier par fichier

### `src/Infrastructure/Persistence/Mongo/MongoTransactional.php`

Toutes les écritures passent par lui, et il traduisait déjà un refus (le verrou optimiste). Il en traduit
deux de plus :

| Refus de MongoDB | Traduction |
|---|---|
| code 112, une autre transaction écrit la même chose | `ConcurrentModificationException` : réessayer |
| code 11000, valeur déjà prise | l'exception de l'index, par exemple « titre déjà utilisé » |

`UNIQUE_INDEXES` associe le **nom** de chaque index à son exception. Le nom est lu dans le message de
MongoDB par une expression régulière, faute de mieux.

**Pourquoi ici, et pas dans `api_platform.yaml` ?** Pour que les noms de Doctrine et de MongoDB ne sortent
pas de `Persistence/`.

### `docs/src/…/MongoTransactional.md`

Le tableau des trois refus, et la règle : un index unique ajouté au mapping s'ajoute aussi à la liste. Celui
de l'inbox en est absent exprès, car ses appelants sont des workers, que Messenger fait recommencer.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testAValueAlreadyTakenIsAConflict` | un cas par index, cinq en tout |
| `testASecondCartForTheSameCustomerIsToBeRetried` | deux premiers ajouts au panier : à réessayer, pas un doublon |
| `testAWriteThatMeetsAnotherOneInProgressIsToBeRetried` | le code 112 |
| `testAnUnexpectedDuplicateIsLeftUntouched` | témoin : un index inconnu ressort tel quel, il n'est pas masqué |
| `testTwoCreationsAtOnceDoNotFailTheServer` | par l'API, avec une vraie transaction laissée ouverte à côté |

## À retenir

Oublier d'inscrire un nouvel index ne casse aucun test : son refus redevient simplement un 500.

---

[← précédent](2026-12-30-1444-cover-more-cases-in-the-customer-api-tests.md) · [index](README.md) · [suivant →](2026-12-30-1451-show-the-addresses-of-a-customer-after-a-status-change.md)
