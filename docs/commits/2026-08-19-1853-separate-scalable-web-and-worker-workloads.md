# Une image, deux rôles, plusieurs instances

> `b7331e2` · *Separate scalable web and worker workloads*
> mercredi 19 août 2026, 18:53 · 23 fichiers, +366 −90

## En bref

Un seul conteneur faisait tourner les pages web **et** les tâches de fond. Pour servir plus de visiteurs, il fallait donc multiplier
aussi les workers, alors que les deux ne souffrent pas pour les mêmes raisons.

```text
même image ─┬─ SUPERVISOR_ROLE=web     → php-fpm             × 3
            └─ SUPERVISOR_ROLE=worker  → Messenger + cron    × 1
```

**Même image** est le point important : avec deux Dockerfile, le worker aurait pu tourner sur un autre code que celui qu'on a testé.

## Fichier par fichier

### `docker-compose.yaml` et `docker-compose.override.yaml`

Le premier décrit le service, partout. Le second, chargé seulement sur un poste de développement, ajoute les ports et le code monté
en direct. Les commentaires « commenter cette ligne en production » disparaissent : une étape manuelle finit toujours par être
oubliée.

`app` et `worker` n'ont plus de nom fixe : Docker refuse de multiplier un conteneur nommé.

### `docker/app/Dockerfile` : quatre étapes

| Étape | Rôle |
|---|---|
| `base` | PHP, ses extensions, Supervisor |
| `vendor` | installe les dépendances de production |
| `prod` | `base` et le code, rien de plus |
| `dev` | ajoute Composer, Xdebug et les outils réseau |

Avant, le dossier `vendor/` du poste était copié tel quel : l'image dépendait de la machine qui la construisait.

### `.dockerignore` *(nouveau)*

L'image pesait 1,8 Go, dont 660 Mo de journaux et 178 Mo d'images de produits. Plus grave, `.env` et ses secrets y entraient aussi.
`config/jwt/public.pem`, elle, **doit** rester : sans cette clé, le service ne reconnaît aucun jeton.

### `docker/nginx/conf.d/default.conf` : le piège

```nginx
set $upstream_host app;
fastcgi_pass $upstream_host:9000;
```

Écrit directement, le nom `app` n'est cherché **qu'une fois, au démarrage**. Avec trois instances, nginx n'en aurait utilisé qu'une.
Le commit rapporte la mesure : trente requêtes, toutes sur la même. Une variable oblige à refaire la recherche. Rien ne signale
l'erreur, puisque le site répond.

### `Makefile`

`make up APP_REPLICAS=4` choisit le nombre d'instances, trois par défaut. `make network` crée lui-même le réseau partagé, pour que le
service démarre sans la passerelle.

### `JwtAuthenticatedUser.php`, `RoleSet.php`

Ils sont déplacés dans l'Infrastructure. Seules leurs adresses changent.

## Ce que la topologie garantit

Seul `nginx` rejoint le réseau de la passerelle. MongoDB et Redis restent invisibles des autres services : ce n'est pas une règle à
respecter, c'est une impossibilité.

## Ce qui n'est pas encore réglé

Une image de produit envoyée à une instance n'existe pas sur les autres. Hors développement, elle serait introuvable. C'est le commit
`97d00d9` qui le règle, en décembre.

---

[← précédent](2026-08-18-0603-centralize-api-test-seeds-by-domain.md) · [index](README.md) · [suivant →](2026-09-02-1230-add-varnish-http-cache-invalidation-for-catalog-events.md)
