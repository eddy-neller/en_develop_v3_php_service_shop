# Noter le traitement dans la même transaction que son effet

> `93f3adb` · *Make the inbox marking join the caller's transaction*
> mardi 13 octobre 2026, 02:33 · 6 fichiers, +148 −75 · sur `main`

## En bref

La note s'écrivait à part. Si l'effet était ensuite annulé, la note **restait** : le message passait pour traité alors
que rien n'avait été fait.

## Le changement : `ProcessedEventLedger.php`

`markProcessed()` utilise `persist()` : elle attend l'enregistrement de celui qui l'appelle. Un test vérifie que les
deux sont annulées ensemble.

---

[← précédent](2026-09-28-1759-document-where-doctrine-access-may-live.md) · [index](README.md) · [suivant →](2026-10-13-0234-document-the-inbox-and-the-outbox.md)
