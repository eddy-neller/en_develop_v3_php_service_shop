# Vérifier qu'un faux jeton est refusé

> `e25dd11` · *Add JWT validation tests on a protected route*
> lundi 14 septembre 2026, 23:16 · 3 fichiers, +157 −0

## En bref

Ce service fait confiance à un jeton qu'il n'a pas émis. Rien ne vérifiait, de bout en bout, qu'il refuse les mauvais. Un seul fichier de
test s'en charge maintenant.

## Fichier par fichier

### `tests/Presentation/Api/Shared/JwtAuthenticationTest.php` *(nouveau)*

La route choisie, `GET /api/shop/customers`, demande `ROLE_ADMIN`.

| Jeton envoyé | Réponse | Ce que cela prouve |
|---|---|---|
| aucun | 401 | la route est protégée |
| **valable, simple utilisateur** | **403** | c'est le témoin |
| expiré | 401 | la date est lue |
| contenu réécrit pour devenir admin | 401 | la signature protège le contenu |
| non signé | 401 | l'algorithme « aucun » est refusé |
| identifiant ou rôles mal formés | 401 | le correctif `7d96542` tient sur une vraie route |

**Pourquoi le témoin compte** : si le test fabriquait mal ses jetons, tous les 401 seraient verts pour une mauvaise raison. Le 403
prouve qu'un jeton fabriqué ici est bien accepté, et que chaque refus vient du défaut ajouté.

Autre choix réfléchi : on réécrit le **contenu**, pas la fin de la signature. Changer son dernier caractère peut ne rien changer,
car une partie de ses bits n'est que du remplissage. Le test aurait été vert par hasard.

### `phpunit.dist.xml`, `AGENTS.md`

La suite `api.jwt` est ajoutée. Elle n'a pas besoin de MongoDB : le droit est vérifié avant toute lecture. Elle est donc rapide, et peut
tourner partout.

## Ce qui n'a pas changé

Aucun code de production.

---

[← précédent](2026-09-14-2316-return-401-instead-of-500-for-malformed-jwt-claims.md) · [index](README.md) · [suivant →](2026-09-14-2316-remove-the-ping-endpoint.md)
