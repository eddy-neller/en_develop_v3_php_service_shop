# Se souvenir des messages déjà traités

> `a85bb27` · *Add an inbox for already processed events*
> lundi 28 septembre 2026, 17:34 · 6 fichiers, +335 −1 · sur `main`

## En bref

Rejouer « créer un client » est sans danger. Rejouer « envoyer un e-mail » ne l'est pas. L'inbox note chaque couple
(événement, handler) traité.

## Fichier par fichier

- `ProcessedEventLedger.php` *(nouveau)* : lit et écrit ces notes.
- `ProcessedEventDocument.php` *(nouveau)* : un index unique garantit qu'un couple n'est noté qu'une fois. Chaque ligne
  s'efface seule à sa date d'expiration.
- `ProcessedEventSource.php` *(nouveau)* : d'où vient l'événement, et combien de temps s'en souvenir.

---

[← précédent](2026-09-24-1930-add-a-commutative-customer-disabling-use-case.md) · [index](README.md) · [suivant →](2026-09-28-1759-document-where-doctrine-access-may-live.md)
