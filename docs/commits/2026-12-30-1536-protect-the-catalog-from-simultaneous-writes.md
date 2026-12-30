# Protéger le catalogue des écritures simultanées

> `1e68565` · *Protect the catalog from simultaneous writes*
> mercredi 30 décembre 2026, 15:36 · 23 fichiers, +575 −134 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## En bref

Trois défauts, une même cause : un cas d'usage **lit**, décide, puis écrit, et une autre requête peut
écrire entre les deux.

| Situation | Ce qui arrivait |
|---|---|
| Un admin supprime une catégorie vide pendant qu'un autre y ajoute un produit | le produit restait sans catégorie : impossible à lire comme à supprimer |
| Deux déplacements croisés, A sous B et B sous A | l'arbre faisait une boucle |
| Suppression groupée de dix produits dans l'admin | dix requêtes simultanées sur le même compteur : il dérivait, ou certaines répondaient 409 |

Deux idées règlent le tout. **Une version** sur la catégorie fait échouer l'écriture devancée. Et au lieu
de rendre cette erreur au client, **l'opération est rejouée du début**.

```text
A : lit « 4 produits » ─ écrit 5 ✓
B : lit « 4 produits » ───────── écrit 5 ✗ (version dépassée)
                                 └─ attend 0 à 30 ms, relit « 5 produits », écrit 6 ✓
```

## Fichier par fichier

### `src/Infrastructure/Persistence/Mongo/MongoTransactional.php`

`transactional()` devient une boucle autour de `attempt()` : douze essais au plus, avec une attente au
hasard entre deux. Le hasard compte : des requêtes qui se sont gênées ne doivent pas repartir ensemble. Au
douzième échec, le client reçoit le 409.

### `src/Application/Shared/Port/TransactionalInterface.php`

Le contrat le dit maintenant : l'opération peut être appelée **plusieurs fois**. Elle doit donc lire
elle-même ce qu'elle modifie. Un objet lu avant l'appel serait enregistré tel quel au second essai, et
écraserait l'autre écriture sans la moindre erreur.

### `src/Infrastructure/Persistence/Mongo/VersionedRemovalListener.php` *(nouveau)*

L'ODM compare la version quand il **modifie** un document, jamais quand il le **supprime**. Cet écouteur
ajoute la comparaison à la suppression.

Le mécanisme est subtil. `postRemove` arrive dans la transaction, après la suppression. L'écouteur relit le
document **hors** de cette transaction : il voit donc encore sa dernière version enregistrée. Si elle diffère
de celle qui avait été lue, il lève l'exception, la transaction est annulée et l'opération rejouée.

### `src/Domain/Catalog/Model/Category.php` et les deux handlers

`receiveChild()` : quand une sous-catégorie arrive, la parente est **enregistrée elle aussi**. Son contenu
change à peine, mais sa version augmente. C'est ce qui fait échouer, au même instant, sa suppression ou son
déplacement sous cette sous-catégorie. `UpdateCategoryByAdmin` ne le fait que si la parente a vraiment
changé, car le formulaire de l'admin la renvoie à chaque fois.

### `MongoCategoryRepository.php`

Supprimer une catégorie supprime aussi, par Gedmo Tree, tout ce qui est rangé sous son chemin. L'agrégat a
déjà vérifié qu'elle est vide. La cascade ne pourrait donc emporter qu'une sous-catégorie arrivée
entre-temps. Le chemin est remplacé par une valeur que personne ne porte, `-`, pour qu'elle ne trouve rien.

### Les autres

| Fichier | Ce qui change |
|---|---|
| `CategoryDocument.php` | le champ `version`, `null` pour les anciennes catégories |
| `ConcurrentModificationException.php` | son commentaire : elle ne sort plus que si tous les essais échouent |
| `src/Application/AGENTS.md`, `src/Infrastructure/AGENTS.md` | les deux règles : lire dans l'opération, versionner un document dont le contenu décide |
| `docs/` (trois fichiers) | le rejeu, et l'image d'un produit supprimé pendant l'envoi, désormais couverte |

## Les tests

`raced()`, dans `MongoPersistenceTestCase`, joue une course à la demande : une écriture directe en base est
glissée **après** la lecture de l'opération et **avant** son enregistrement, au premier essai seulement.

| Test | Ce qu'il prouve |
|---|---|
| `testTheProductCountKeepsTheOtherProduct` | le compteur garde les deux ajouts |
| `testACategoryThatReceivesAProductMeanwhileIsNotDeleted` et `…AChild…` | plus d'orphelin |
| `testAnImageThatLosesTheRaceReplacesTheOther` | le second envoi d'image aboutit, au lieu d'un 409 |
| `testAWriteLosingTheRaceKeepsTheOther` (client, panier) | les deux écritures sont conservées, en deux essais |
| `testALockFailureIsRetriedThenSurfacesAsAConflict` | si tous les essais échouent, le conflit ressort |
| `testACategorySavedBeforeVersionsExisted…` | les anciens documents restent modifiables et supprimables |
| `testAProductIsDeletedOutsideATransaction` | les fixtures, hors transaction, marchent encore |

## À retenir

Lire un agrégat **avant** `transactional()` est le piège à venir : aucune erreur, aucun test rouge, et une
écriture perdue de temps en temps.

---

[← précédent](2026-12-30-1516-cover-the-catalog-api-case-by-case.md) · [index](README.md) · [suivant →](2026-12-30-1539-refuse-a-product-price-above-a-million-euros.md)
