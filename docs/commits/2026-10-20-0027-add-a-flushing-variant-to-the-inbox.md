# Ajouter un marquage qui s'enregistre tout seul

> `38aa3b6` · *Add a flushing variant to the inbox*
> mardi 20 octobre 2026, 00:27 · 4 fichiers, +261 −80 · sur `main`

## En bref

Le handler d'un message du bus n'ouvre pas la transaction : c'est le cas d'usage qui le fait. Un `markProcessed()` appelé
ensuite n'aurait **jamais** été enregistré, sans erreur.

## Le changement

`markProcessedAndFlush()` enregistre tout de suite. Il faut l'appeler **après** l'effet. Une panne entre les deux fait
rejouer le message, ce qui est sans danger. Dans l'autre ordre, le message serait perdu.

---

[← précédent](2026-10-13-0234-document-the-inbox-and-the-outbox.md) · [index](README.md) · [suivant →](2026-10-20-0050-split-messenger-events-by-provenance.md)
