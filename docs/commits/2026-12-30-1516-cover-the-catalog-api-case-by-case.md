# Couvrir l'API du catalogue cas par cas

> `2a42804` · *Cover the catalog API case by case*
> mercredi 30 décembre 2026, 15:16 · 4 fichiers, +1011 −1261 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## En bref

Aucun code de production ne change. C'est pour le catalogue ce que `ec7f8af` était pour les clients : les
tests comparent la réponse entière et le contenu de la base, plus seulement des codes de statut.

## Fichier par fichier

| Fichier | Ce qui change |
|---|---|
| `CategoryTest.php`, `ProductTest.php` | réécrits, un test par comportement et un cas nommé par situation |
| `CatalogTestDataTrait.php` | les données communes aux deux |
| `InMemoryProductImageStorage.php` | `count()`, pour vérifier qu'aucune image ne reste |

## Ce que les tests couvrent en plus

| Sujet | Exemple |
|---|---|
| Filtres, tris, pages | recherche sans accent, tri par niveau puis par titre, page au-delà de la dernière |
| Valeurs refusées | chaque champ, à la création **et** à la modification, en français et en anglais |
| Un refus ne change rien | la base est relue après chaque refus |
| Compteurs | le nombre de produits d'une catégorie, après chaque écriture |
| Arbre des catégories | déplacer une branche, refuser de la mettre dans elle-même |

## À retenir

Comme pour les clients, les commits suivants corrigent ce qui touche les mêmes écrans : concurrence, prix,
espaces, filtres et recherche.

---

[← précédent](2026-12-30-1455-answer-one-message-for-an-empty-field-of-an-address.md) · [index](README.md) · [suivant →](2026-12-30-1536-protect-the-catalog-from-simultaneous-writes.md)
