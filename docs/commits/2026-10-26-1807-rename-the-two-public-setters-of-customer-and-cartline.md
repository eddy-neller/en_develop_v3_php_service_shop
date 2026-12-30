# Renommer deux méthodes « set »

> `617bf0f` · *Rename the two public setters of Customer and CartLine*
> lundi 26 octobre 2026, 18:07 · 6 fichiers, +8 −8 · sur `main`

## Le changement

`setDefaultAddress()` devient `changeDefaultAddress()`, `setQuantity()` devient `changeQuantity()`. Un objet métier change
par une action, pas par l'écriture d'un champ. Aucun effet pour l'API.

---

[← précédent](2026-10-26-1655-enforce-the-clean-architecture-dependency-rule-with-phpat.md) · [index](README.md) · [suivant →](2026-10-26-1807-add-equals-to-customerstatus.md)
