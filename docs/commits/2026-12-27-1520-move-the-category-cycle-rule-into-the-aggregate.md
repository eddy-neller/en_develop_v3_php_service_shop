# Mettre la règle des boucles dans la catégorie

> `94d8f9b` · *Move the category cycle rule into the aggregate*
> dimanche 27 décembre 2026, 15:20 · 6 fichiers, +81 −37 · sur `main`

## Le changement

`Category::moveTo()` refuse ce déplacement, avec `CategoryCycleException` *(nouveau)*. Le cas d'usage lui dit seulement si
le nouveau parent est un descendant, car une catégorie ne connaît que son parent direct. Mêmes messages, même 400.

---

[← précédent](2026-12-27-1520-refuse-to-load-an-inconsistent-customer-or-cart.md) · [index](README.md) · [suivant →](2026-12-27-1542-name-every-domain-rule-in-an-assert-method.md)
