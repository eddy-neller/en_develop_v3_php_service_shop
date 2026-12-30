# Répondre 422 quand la quantité manque

> `aaf1065` · *Answer 422 to a cart line update without a quantity*
> lundi 28 décembre 2026, 16:45 · 2 fichiers, +15 −0 · sur `main`

## Le changement : `CartLinePatchInput.php`

`#[Assert\NotNull]` sur `$quantity`. Avec un corps `{}`, la propriété restait non initialisée.
`Assert\Range` ne dit rien d'une valeur absente, donc la validation passait. Le processor lisait ensuite
la propriété, et PHP levait une erreur : **500**.

`Range`, comme la plupart des contraintes de Symfony, ignore une valeur absente. L'exiger est le travail
d'une autre contrainte.

## Les tests

Un cas « Missing quantity » dans les tests d'API du panier : 422, avec le nom du champ.

---

[← précédent](2026-12-28-1642-refuse-a-zero-quantity-when-updating-a-cart-line.md) · [index](README.md) · [suivant →](2026-12-28-1725-quote-a-business-rule-that-still-exists-in-the-agents-files.md)
