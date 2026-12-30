# Une seconde façon de noter « déjà fait »

> `38aa3b6` · *Add a flushing variant to the inbox*
> mardi 20 octobre 2026, 00:27 · 4 fichiers, +261 −80

## En bref

Depuis `93f3adb`, la note « déjà traité » s'enregistre avec l'effet, dans la même transaction. Mais la réaction aux annonces de
l'autre service **ne tient pas** cette transaction : elle lance une commande, et c'est la commande qui enregistre.

```text
réaction → commande → [transaction ouverte et fermée ici]
        → markProcessed() → prépare une écriture que personne ne déclenche
```

La note n'aurait jamais été écrite, sans aucune erreur. Il faut donc une seconde méthode, qui écrit tout de suite.

## Fichier par fichier

### `ProcessedEventLedger.php`

```php
public function markProcessedAndFlush(...): void
{
    $this->markProcessed($eventId, $handler, $source);
    $this->documentManager->flush();
}
```

### `ProcessedEventLedgerInterface.php` : laquelle choisir ?

Une seule question décide : **qui tient la transaction de l'effet ?**

| Réponse | Méthode | Garantie |
|---|---|---|
| la réaction elle-même | `markProcessed()` | l'effet et la note, ou rien |
| quelqu'un d'autre, ou un service externe | `markProcessedAndFlush()` | l'effet peut être rejoué une fois |

Et l'ordre n'est pas libre. Noter **avant**, c'est risquer de perdre l'effet pour toujours. Noter **après**, c'est risquer de le
refaire, ce qui est sans danger si le cas d'usage est bien écrit.

### `Inbox.md`

La documentation admettait seulement le premier cas. Elle dit maintenant que toutes les réactions entre services sont dans le second,
et que leurs cas d'usage **doivent** donc supporter d'être rejoués.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testTheFlushingVariantIsDurableWithoutATransaction` | la note est écrite seule |
| **`testMarkProcessedAloneWritesNothing`** | le piège existe bien : zéro ligne |
| `testTheFlushingVariantSurvivesALaterRollback` | pourquoi il ne faut jamais noter avant |

Le deuxième est original : il documente un comportement dangereux, pour que personne ne le découvre en production.

---

[← précédent](2026-10-13-0234-document-the-inbox-and-the-outbox.md) · [index](README.md) · [suivant →](2026-10-20-0050-split-messenger-events-by-provenance.md)
