# Noter « déjà fait » en même temps que l'effet

> `93f3adb` · *Make the inbox marking join the caller's transaction*
> mardi 13 octobre 2026, 02:33 · 6 fichiers, +148 −75

## En bref

L'inbox, écrite quinze jours plus tôt (`a85bb27`), notait chaque événement traité par une écriture **à part**. Voici ce qui pouvait
arriver :

```text
effet commencé → « déjà fait » noté → l'effet échoue et s'annule
→ le message revient → « déjà fait » → ignoré : l'effet n'aura jamais lieu
```

Aucune erreur n'aurait signalé la perte. La note rejoint donc la transaction de l'effet : les deux sont enregistrés, ou aucun.

## Fichier par fichier

### `ProcessedEventLedger.php`

```php
$this->documentManager->persist($document);   // avant : une écriture directe et immédiate
```

`persist()` prépare sans écrire. C'est la transaction de l'appelant qui enregistre tout ensemble. Le code qui ignorait les doublons
disparaît : un doublon fait maintenant échouer **toute** la transaction, et c'est voulu, puisque l'effet ne doit pas être appliqué
deux fois.

### `ProcessedEventLedgerInterface.php`

Le contrat prévient d'un piège : appelée hors transaction, cette méthode **n'écrit rien et ne le dit pas**.

L'ancienne variante n'est pas gardée à côté. Même signature, garantie plus faible : quelqu'un l'aurait choisie par erreur. Le nom à
lui donner le jour venu est déjà réservé, `markProcessedAndFlush()`. Ce jour arrive une semaine plus tard (`38aa3b6`).

### `MongoPersistenceTestCase.php`

Une aide répétée dans deux tests y est regroupée.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testTheMarkingIsCommittedWithTheBusinessWrite` | les deux sont là |
| **`testTheMarkingIsRolledBackWithTheBusinessWrite`** | l'effet échoue, la note disparaît |
| `testASecondMarkingFailsItsTransaction…` | un doublon n'applique pas l'effet deux fois |

Le deuxième est le seul qui voit la différence avec l'ancien code. Tous les autres seraient restés verts.

---

[← précédent](2026-09-28-1759-document-where-doctrine-access-may-live.md) · [index](README.md) · [suivant →](2026-10-13-0234-document-the-inbox-and-the-outbox.md)
