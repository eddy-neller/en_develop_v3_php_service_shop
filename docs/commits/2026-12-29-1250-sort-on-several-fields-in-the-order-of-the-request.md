# Trier dans l'ordre des champs demandés

> `468dc6f` · *Sort on several fields in the order of the request*
> mardi 29 décembre 2026, 12:50 · 10 fichiers, +72 −29 · sur `main`

## En bref

On demandait « trier par date, puis par nom », et la liste revenait triée par nom d'abord. Le serveur
parcourait **sa propre liste** de champs autorisés pour construire le tri, et ignorait donc l'ordre de la
requête. Or dans un tri à plusieurs champs, l'ordre est tout : le premier trie, les suivants départagent
les ex æquo.

Dans ce service, le défaut avait une seconde moitié : le **cache**. La clé d'une liste rangeait les champs
de tri par ordre alphabétique. Une fois le tri corrigé, deux listes différentes auraient partagé la même
entrée, et l'une aurait été servie à la place de l'autre.

```text
order[level], order[title]   → triées par niveau, puis par titre ┐ avant : même clé de cache
order[title], order[level]   → triées par titre, puis par niveau ┘ après : deux clés
```

## Fichier par fichier

### `src/Presentation/Shared/State/CollectionParameterNormalizerTrait.php`

La boucle est retournée : elle parcourt les champs **demandés** et garde ceux qui sont autorisés, au lieu
de parcourir les champs autorisés et de chercher ceux qui sont demandés. La liste blanche protège
toujours autant ; seul l'ordre suivi change.

### `DisplayListCategoryQuery.php` et `DisplayListProductQuery.php`

`normalizedOrderBy()` et son `ksort()` disparaissent : la clé contient le tri tel que demandé. Les
**filtres**, eux, restent triés, car leur ordre ne change pas la réponse.

### `DisplayListAddressQueryHandler.php`

Les adresses sont triées en mémoire, un champ après l'autre. `usort()` est **stable** : il garde l'ordre
des éléments égaux. Le dernier tri appliqué l'emporte donc, et il faut partir du dernier critère pour finir
par le premier : `array_reverse($orderBy)`.

### Documentation

`docs/query_cache.md` et `src/Application/AGENTS.md` disaient de ranger aussi le tri. Ils disent maintenant
l'inverse, avec la raison.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testQueryCacheKeyDependsOnTheOrderOfSortFields` (catégories, produits) | deux ordres donnent deux clés |
| `testQueryCacheKeyIsStableWhenFiltersAreReordered` | témoin : les filtres, eux, gardent une clé commune |
| `testHandleSortsOnTheFirstFieldThenOnTheSecond` | ville puis nom, avec deux adresses dans la même ville |
| `testColCatalogCategorySortsOnTheFirstFieldThenOnTheSecond` | par l'API, après avoir vérifié qu'il y a plusieurs niveaux |

---

[← précédent](2026-12-29-1231-explain-why-a-title-without-letter-or-digit-is-refused.md) · [index](README.md) · [suivant →](2026-12-29-1252-refuse-every-invalid-identifier-with-the-same-message.md)
