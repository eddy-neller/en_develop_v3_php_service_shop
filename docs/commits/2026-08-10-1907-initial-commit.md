# Créer le service boutique

> `7eb3068` · *Initial commit*
> lundi 10 août 2026, 19:07 · 35 fichiers, +6836 −0 · sur `main`

## En bref

La boutique vivait dans une seule grande application. Ce commit pose un service à part, vide de tout métier. Il prouve
un seul point : il peut reconnaître un utilisateur **sans rien demander** au service qui l'a connecté.

```text
service_identity  signe un jeton avec sa clé privée
service_shop      vérifie la signature avec la clé publique
```

## Fichier par fichier

| Fichier *(nouveau)* | Rôle |
|---|---|
| `src/Security/JwtAuthenticatedUser.php` | l'utilisateur, reconstruit à partir du jeton seul, sans base |
| `src/Controller/PingController.php` | une route de démonstration, qui rend l'identifiant et les rôles lus |
| `config/packages/lexik_jwt_authentication.yaml` | ne connaît que la clé **publique** |
| `docker-compose.yaml`, `docker/`, `Makefile` | nginx, PHP et les commandes du projet |

## Les tests

`tests/Functional/PingTest.php` couvre la route de démonstration. La paire de clés de `config/jwt/test/` ne sert qu'aux
tests : elle n'a aucun lien avec les vraies.

## À retenir

Un service qui vérifie ne doit pas pouvoir **fabriquer** un jeton. La clé privée n'entre jamais ici.

---

[index](README.md) · [suivant →](2026-08-12-0342-extraction-du-bounded-context-shop-en-service-autonome.md)
