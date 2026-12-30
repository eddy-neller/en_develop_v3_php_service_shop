# Un jeton mal formé répond 401, plus 500

> `7d96542` · *Return 401 instead of 500 for malformed JWT claims*
> lundi 14 septembre 2026, 23:16 · 4 fichiers, +70 −4

## En bref

La signature d'un jeton prouve qui l'a fabriqué, pas que son contenu est correct. Un jeton bien signé, mais dont l'identifiant n'était
pas un UUID, provoquait une **erreur 500** : le service semblait en panne alors qu'il fallait simplement refuser.

## Fichier par fichier

### `src/Infrastructure/Symfony/Security/JwtAuthenticatedUser.php`

Trois exceptions changent de type :

```php
throw new InvalidTokenException('JWT subject must be a valid UUID.');   // avant : InvalidArgumentException
```

C'est tout le correctif, et il tient à un détail : le composant qui lit le jeton ne rattrape **que** les exceptions de sécurité et les
transforme en 401. Toute autre traverse et devient une erreur 500. Un commentaire l'écrit au-dessus de la méthode, car la prochaine
vérification ajoutée ici pourrait refaire l'erreur.

### `JwtAuthenticatedUserTest.php` *(nouveau)*

| Cas | Ce qu'il prouve |
|---|---|
| identifiant qui n'est pas un UUID, ou pas un texte | refus propre |
| rôles qui ne sont pas une liste, ou un rôle qui n'est pas un texte | refus propre |
| aucun rôle | accepté, avec une liste vide |

### `phpunit.dist.xml`, `AGENTS.md`

Une suite `infra.symfony.security` est ajoutée : le dossier n'était lancé par aucune.

## Ce qui n'a pas changé

Aucun jeton valable n'est refusé. Le commit suivant, `e25dd11`, vérifie le même comportement sur une vraie adresse.

---

[← précédent](2026-09-14-2200-align-the-health-route-with-service-identity.md) · [index](README.md) · [suivant →](2026-09-14-2316-add-jwt-validation-tests-on-a-protected-route.md)
