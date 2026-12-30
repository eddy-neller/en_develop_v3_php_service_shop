# Donner un nom à chaque règle métier

> `753dfbe` · *Name every domain rule in an assert method*
> dimanche 27 décembre 2026, 15:42 · 4 fichiers, +114 −34 · sur `main`

## Le changement

`if (…) throw` devient `$this->assertRoomForAnAddress()`. On lit la règle au lieu de la deviner. `DomainConventionTest`
refuse un `throw` écrit ailleurs. Aucun comportement ne change.

---

[← précédent](2026-12-27-1520-move-the-category-cycle-rule-into-the-aggregate.md) · [index](README.md) · [suivant →](2026-12-27-1620-return-copies-of-the-addresses-and-cart-lines.md)
