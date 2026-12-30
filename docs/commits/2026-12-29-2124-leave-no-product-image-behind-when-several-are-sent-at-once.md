# Ne laisser aucune image orpheline après des envois simultanés

> `150725c` · *Leave no product image behind when several are sent at once*
> mardi 29 décembre 2026, 21:24 · 3 fichiers, +87 −0 · sur `main`

## En bref

Remplacer l'image d'un produit, c'est écrire le nouveau fichier, enregistrer son nom, puis supprimer
l'ancien. Quand deux envois se croisent, tous deux lisent la **même** ancienne image : chacun supprime
celle-là, et l'image du premier reste dans le bucket sans que rien ne la désigne.

```text
envoi A : lit « ancienne » → écrit A → enregistre A → supprime « ancienne »
envoi B : lit « ancienne » → écrit B → enregistre B → supprime « ancienne »
                                                       A : orphelin, pour toujours
```

Le produit porte maintenant une **version**. Le second envoi voit que le produit a changé depuis sa
lecture : il est refusé (409), et son fichier est retiré.

## Fichier par fichier

### `src/Infrastructure/Persistence/Mongo/Catalog/ProductDocument.php`

`#[MongoDB\Version]` : à chaque modification, l'ODM vérifie que la version en base est celle qu'il a lue,
puis l'augmente. Le champ accepte `null`, pour les produits enregistrés avant. Le panier et le client
fonctionnaient déjà ainsi.

### `docs/image_storage.md`

Le comportement, et le cas qui reste : un envoi validé pendant les quelques millisecondes où le produit est
en train d'être supprimé. Ce cas disparaît au commit `1e68565`.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testAnImageThatLosesTheRaceIsRejectedAsAConflict` | le perdant reçoit un conflit |
| `testAnImageOfAProductDeletedMeanwhileIsRejectedAsAConflict` | un produit supprimé entre-temps ne répond plus 200 |
| `testAProductSavedBeforeVersionsExistedCanStillBeChanged` | les anciens documents, sans version, restent modifiables |

---

[← précédent](2026-12-29-1901-sort-texts-without-their-case-nor-their-accents.md) · [index](README.md) · [suivant →](2026-12-29-2125-answer-the-usual-message-when-a-product-image-is-not-a-file.md)
