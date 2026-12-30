# Trier les textes sans la casse ni les accents

> `f10d3ea` · *Sort texts without their case nor their accents*
> mardi 29 décembre 2026, 19:01 · 9 fichiers, +81 −9 · sur `main`

## En bref

MongoDB et PHP comparent les textes **octet par octet**. Dans cet ordre, toutes les majuscules passent
avant les minuscules, et les lettres accentuées après tout le reste.

```text
avant   Tapis, anneau, zeste, Étui
après   anneau, Étui, Tapis, zeste
```

## Fichier par fichier

### `MongoProductRepository.php` et `MongoCategoryRepository.php`

Trier par `title` trie en fait par `slug`. Le slug est le titre en minuscules et sans accents, exactement
ce qu'il faut comparer. Il a déjà un index unique, donc le tri ne coûte rien de plus et n'exige aucun champ
nouveau.

### `DisplayListAddressQueryHandler.php`

Les adresses n'ont pas de slug et sont triées en mémoire. `sortable()` prépare le texte : la forme NFD
sépare chaque lettre de son accent (« é » devient « e » + accent), puis l'expression retire les accents, et
le reste passe en minuscules.

### `src/Infrastructure/AGENTS.md`

La règle « Trier un texte », pour les prochaines listes.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testHandleSortsTheTextsWithoutTheirCaseNorTheirAccents` | nom, ville et pays d'une adresse |
| `testCol…SortsTheTitleWithoutItsCaseNorItsAccents` (catégories, produits) | par l'API, dans les deux sens |

Trois attentes changent d'ordre dans les tests des repositories : elles figeaient l'ancien comportement,
« Étui rigide » en dernier.

---

[← précédent](2026-12-29-1312-run-the-pipeline-before-a-merge-not-after-it.md) · [index](README.md) · [suivant →](2026-12-29-2124-leave-no-product-image-behind-when-several-are-sent-at-once.md)
