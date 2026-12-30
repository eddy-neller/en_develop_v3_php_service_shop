# Ignorer les espaces autour des champs du catalogue

> `4b19fba` · *Ignore the spaces around the fields of the catalog*
> mercredi 30 décembre 2026, 15:40 · 6 fichiers, +32 −5 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## Le changement

`normalizer: 'trim'` sur les contraintes de titre, sous-titre et description, dans les quatre DTO du
catalogue (catégorie et produit, création et modification). C'est le correctif de `a0d9e8e`, appliqué aux
produits et aux catégories, pour les deux mêmes raisons :

- un titre de 100 caractères suivi d'une espace était refusé, alors que l'espace n'est pas enregistrée ;
- un champ fait d'espaces échouait plus loin, avec un message qui ne nommait pas le champ.

## Les tests

Textes les plus longs entourés d'espaces (acceptés), `' a '` (trop court), champs faits d'espaces (refus qui
nomme le champ), pour les produits et les catégories.

---

[← précédent](2026-12-30-1539-refuse-a-product-price-above-a-million-euros.md) · [index](README.md) · [suivant →](2026-12-30-1541-answer-one-message-for-an-empty-field-of-the-catalog.md)
