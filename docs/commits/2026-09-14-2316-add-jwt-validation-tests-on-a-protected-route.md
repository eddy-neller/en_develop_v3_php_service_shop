# Tester la validation du jeton sur une vraie route

> `e25dd11` · *Add JWT validation tests on a protected route*
> lundi 14 septembre 2026, 23:16 · 3 fichiers, +157 −0 · sur `main`

## Les tests : `JwtAuthenticationTest.php` *(nouveau)*

| Cas | Réponse |
|---|---|
| pas de jeton, jeton expiré, réécrit, non signé, identifiant ou rôles invalides | 401 |
| jeton valide sans le rôle admin | 403 |

Le 403 sert de témoin : il prouve que le jeton a été **accepté**. Sans lui, un service qui refuse tout passerait aussi.

---

[← précédent](2026-09-14-2316-return-401-instead-of-500-for-malformed-jwt-claims.md) · [index](README.md) · [suivant →](2026-09-14-2316-remove-the-ping-endpoint.md)
