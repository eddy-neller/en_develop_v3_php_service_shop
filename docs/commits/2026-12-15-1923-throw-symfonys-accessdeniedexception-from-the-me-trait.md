# Remplacer une exception dépréciée

> `a39bc0d` · *Throw Symfony's AccessDeniedException from the /me trait*
> mardi 15 décembre 2026, 19:23 · 1 fichier, +1 −1 · sur `main`

## En bref

API Platform retire sa classe `AccessDeniedException`. Son remplaçant conseillé répondrait 403 à une requête sans jeton,
alors qu'il faut 401.

## Le changement

`CustomerMeSecurityTrait` lève celle de Symfony, la classe mère de l'ancienne.

---

[← précédent](2026-12-15-1523-refactor-the-integration-events-into-an-identity-layout-skip.md) · [index](README.md) · [suivant →](2026-12-15-1956-remove-the-unused-file-name-and-extension-from-fileinterface.md)
