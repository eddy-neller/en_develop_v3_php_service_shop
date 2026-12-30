# Un cache devant le catalogue, vidé au bon moment

> `02e06f2` · *Add Varnish HTTP cache invalidation for catalog events*
> mercredi 2 septembre 2026, 12:30 · 21 fichiers, +519 −98

## En bref

Le catalogue est lu mille fois plus qu'il n'est modifié. Varnish se place devant et garde les réponses publiques en mémoire. La
difficulté n'est pas de garder, c'est de **savoir quand jeter**.

```text
PATCH produit → commit MongoDB → cache Redis vidé → « BAN » envoyé à Varnish → réponse
```

Tout se fait avant la réponse : l'administrateur qui recharge voit sa modification.

## Fichier par fichier

### `docker/varnish/conf/default.vcl` *(nouveau)* : les règles

- **Une requête avec connexion ou cookie n'est jamais mise en cache.** Sinon, un visiteur pourrait recevoir la page d'un autre.
- **La demande de vidage est traitée en premier**, avant le filtre des méthodes. Placée après, elle serait transmise à nginx et
  ignorée, sans erreur.
- **Seul le réseau interne peut vider.** De l'extérieur, la réponse est 405.
- Une réponse périmée peut encore servir une heure si nginx est tombé.

### `CatalogHttpCacheTags.php` *(nouveau)*

Varnish range les réponses par les adresses qu'elles contiennent. Cette classe dit lesquelles jeter pour chaque événement :

| Événement | Adresses jetées |
|---|---|
| toujours | les deux listes |
| un produit change | lui, et sa catégorie |
| un produit change de catégorie | lui, l'ancienne **et** la nouvelle |

Les listes sont toujours là, car un produit nouveau n'apparaît encore dans aucune page.

### `CacheInvalidationMiddleware.php`

Il vidait Redis ; il vide aussi Varnish, avec les mêmes événements.

### `CategoryResource.php`, `ProductResource.php`

`max_age` passe de 21 600 à **0**. Un cache partagé se vide ; celui du navigateur, non. Pendant six heures, un visiteur aurait gardé
l'ancien prix sans qu'on puisse rien y faire.

### `docker-compose.prod.yaml` *(nouveau)* et l'override

En production, la passerelle parle à Varnish. En développement, elle parle directement à nginx : le profileur de Symfony décrirait
sinon une requête servie par le cache, donc une ancienne.

### `config/packages/api_platform.yaml`, `NullPurger`

En test, le vidage ne fait rien : aucune suite n'a besoin de Varnish.

## Les tests

`CatalogHttpCacheTagsTest` vérifie les trois lignes du tableau, et qu'un événement inconnu ne jette rien. Le fichier VCL, lui, n'a pas
de test automatique : la documentation donne la vérification à faire à la main.

## Ce qu'il faut savoir

- Ce vidage est un appel réseau fait après l'enregistrement. Si Varnish ne répond pas, la modification est **enregistrée mais la
  réponse peut être une erreur**. Le point est connu et reporté.
- `docs/varnish_cache.md` affirme dans ce même commit que `max-age=21600` « reste le contrat navigateur », ce que le code contredit. La documentation a été corrigée depuis.

---

[← précédent](2026-08-19-1853-separate-scalable-web-and-worker-workloads.md) · [index](README.md) · [suivant →](2026-09-14-1818-share-symfony-locks-across-replicas-via-redis.md)
