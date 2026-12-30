# Un PATCH peut effacer la description d'une catégorie

> `1cacd38` · *Let a PATCH clear the description of a category*
> lundi 28 décembre 2026, 15:16 · 9 fichiers, +91 −8 · sur `main`

## Le changement

`{"description": null}` était ignoré, comme la société d'une adresse au commit précédent (`d5078ab`). Le
remède est le même : la commande porte `descriptionProvided`, à côté de `parentProvided` qui existait déjà
pour la catégorie parente.

Le handler passe maintenant la commande entière à `updateCategory()`, au lieu d'une liste d'arguments qui
s'allongeait.

La documentation `docs/src/Presentation/Catalog/ApiResource/CategoryResource.md` précise la règle : pour
le **titre**, qui est obligatoire, `null` veut toujours dire « absent ». Un titre ne s'efface pas.

## Pour comparer

`service_identity` a résolu le même besoin autrement (`a903138`), avec des setters dans son DTO. Les
services ne partagent aucun code : chacun garde sa manière.

---

[← précédent](2026-12-28-1506-let-a-patch-clear-the-company-of-an-address.md) · [index](README.md) · [suivant →](2026-12-28-1559-let-an-admin-reactivate-a-disabled-customer.md)
