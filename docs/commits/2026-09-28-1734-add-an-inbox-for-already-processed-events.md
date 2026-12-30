# Se souvenir de ce qui a déjà été traité

> `a85bb27` · *Add an inbox for already processed events*
> lundi 28 septembre 2026, 17:34 · 6 fichiers, +335 −1

## En bref

Un message peut être livré deux fois : le worker fait son travail, puis s'arrête avant de le confirmer. Pour « créer un client », ce
n'est pas grave, le second essai ne fait rien. Pour « envoyer un e-mail », si.

L'**inbox** répond à la question « ai-je déjà fait ça ? » :

```text
événement reçu → hasProcessed ? ── oui → on ignore
                       └ non → effet → markProcessed
```

## Fichier par fichier

### `ProcessedEventDocument.php` *(nouveau)*

Une ligne par couple **événement + réaction** : le même événement peut avoir deux réactions, et avoir fait l'une ne dispense pas de
l'autre.

L'index unique est la vraie garantie. La lecture qui précède ne suffit pas : deux workers peuvent lire « non » au même instant.

### `ProcessedEventLedger.php` *(nouveau)*

```php
['$setOnInsert' => [...]], ['upsert' => true]
```

Un second marquage ne modifie rien, pas même la date. Et si deux workers écrivent ensemble, le perdant reçoit une erreur de doublon
(11000), qui est ignorée : la ligne existe, c'est ce qu'on voulait. **Toute autre erreur remonte.**

### `ProcessedEventSource.php` *(nouveau)*

D'où vient l'événement, et donc combien de temps s'en souvenir :

| Provenance | Durée | Pourquoi |
|---|---|---|
| le bus | 30 jours | la file garde un message 14 jours au plus |
| l'outbox | 7 jours | on peut rejouer un échec à la main |

MongoDB efface seul les lignes expirées. Se souvenir plus longtemps qu'une redistribution possible ne protégerait de rien.

### `ProcessedEventLedgerInterface.php` *(nouveau)*

Elle dit honnêtement la limite : on note **après** l'effet. Un arrêt entre les deux fait rejouer. L'inbox évite donc le doublon
courant, et chaque cas d'usage doit rester sans danger pour le reste.

## Les tests

| Cas | Ce qu'il prouve |
|---|---|
| **marquer deux fois** | une seule ligne, dates inchangées |
| deux réactions au même événement | elles ne se confondent pas |
| les deux provenances | chacune sa durée |

Un test qui ne marquerait qu'une fois passerait même sans index : c'est pour cela que le premier existe.

## Ce qui n'est pas encore fait

Rien ne l'utilise. Le premier usage arrive avec `bf683eb`, trois semaines plus tard.

---

[← précédent](2026-09-24-1930-add-a-commutative-customer-disabling-use-case.md) · [index](README.md) · [suivant →](2026-09-28-1759-document-where-doctrine-access-may-live.md)
