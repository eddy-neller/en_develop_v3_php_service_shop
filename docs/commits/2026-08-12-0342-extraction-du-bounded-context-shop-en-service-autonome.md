# Le catalogue part dans son propre service

> `af128a8` · *Extraction du bounded context Shop en service autonome*
> mercredi 12 août 2026, 03:42 · 250 fichiers, +32035 −3316

## En bref

Jusqu'ici, ce service savait seulement reconnaître un jeton de connexion. Il reçoit maintenant sa première vraie fonction : le
**catalogue** (produits et catégories), repris de l'ancienne application, avec **sa propre base MongoDB**.

```text
Domain, Application, Presentation     repris sans changer une ligne de logique
              │ (ports)
Infrastructure/Persistence/Mongo      entièrement nouveau
```

C'est l'expérience qui valide l'architecture : si les règles métier ne connaissent pas la base, on peut changer la base. Les 155 tests
qui simulent les ports ont été repris tels quels.

Ce commit est énorme (250 fichiers) parce qu'il embarque tout le socle. Voici ce qui est propre à ce service.

## Fichier par fichier

### `MongoTransactional.php` *(nouveau)* : le cœur

```php
$result = $operation();
$this->documentManager->flush(['withTransaction' => true]);
```

MongoDB ne rend atomiques **que les écritures d'un même `flush`**. D'où une règle sans exception : un repository prépare
(`persist()`) et n'écrit jamais lui-même. Un `flush()` ajouté dans un repository casserait la garantie, et **aucun test existant ne le
verrait**.

### `docker/mongodb/mongod.conf`

MongoDB refuse les transactions sur un serveur isolé : il lui faut un « replica set », même d'un seul membre. L'oublier ne provoque
aucune erreur au démarrage. Le réglage est donc dans un fichier versionné et commenté, pas dans une option de ligne de commande que
quelqu'un nettoierait.

### `CategoryDocument.php`, `MongoCategoryRepository.php`

Deux choses que PostgreSQL faisait seul deviennent du code :

| Avant | Maintenant |
|---|---|
| l'arbre des catégories, tenu par une extension | `parentId` et `level` ; déplacer une catégorie recalcule sa descendance |
| la suppression en cascade | `delete()` parcourt les sous-catégories et leurs produits |

Sans ce second point, un produit pointerait vers une catégorie disparue, sans erreur.

### `MongoProductRepository.php`

Une page de produits a besoin de leurs catégories. Elles sont chargées en **une** requête pour toute la page, au lieu d'une par
produit. Le tri par titre de catégorie n'est plus possible : l'option est ignorée.

### Les index uniques

Vérifier qu'un titre est libre avant d'écrire ne protège pas de deux demandes simultanées. Seul l'index le fait. Il n'y a pas de
migration : ils se posent avec `make db-index`.

## Les tests

`MongoTransactionalTest` écrit un document valide **puis** un document refusé par un index, et vérifie que le premier a disparu. Sans
replica set, il échoue. Le commit indique l'avoir éprouvé en retirant la transaction : les deux cas deviennent rouges.

## Pièges rencontrés, notés dans `AGENTS.md`

- **Docker limite à 1 024 fichiers ouverts, MongoDB en veut 64 000.** En dessous, il ne ralentit pas : il plante.
- **Des groupes déclarés mais jamais activés** : les listes exposaient tous les champs.
- **Vider les collections au lieu de les supprimer** entre deux tests : 0,8 ms contre 155.

## Ce qui n'a pas changé

Le catalogue existe encore dans `service_identity`. Les deux cohabitent le temps de valider celui-ci.

J'ai lu la persistance, la configuration et la documentation. Le code repris tel quel et les longs tests n'ont été que parcourus.

---

[← précédent](2026-08-10-1907-initial-commit.md) · [index](README.md) · [suivant →](2026-08-13-0558-publish-catalog-domain-events-through-a-mongodb-outbox.md)
