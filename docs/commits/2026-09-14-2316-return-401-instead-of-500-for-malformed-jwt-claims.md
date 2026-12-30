# Répondre 401 à un jeton mal formé

> `7d96542` · *Return 401 instead of 500 for malformed JWT claims*
> lundi 14 septembre 2026, 23:16 · 4 fichiers, +70 −4 · sur `main`

## Le changement : `JwtAuthenticatedUser.php`

Un jeton bien signé peut quand même contenir n'importe quoi, un identifiant qui n'est pas un UUID par exemple. L'erreur
levée n'était pas une erreur **de sécurité** : Symfony en faisait une panne. Elle devient une `InvalidTokenException`,
donc un 401.

---

[← précédent](2026-09-14-2200-align-the-health-route-with-service-identity.md) · [index](README.md) · [suivant →](2026-09-14-2316-add-jwt-validation-tests-on-a-protected-route.md)
