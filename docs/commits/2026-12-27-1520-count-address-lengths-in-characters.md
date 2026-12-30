# Compter les caractères d'une adresse, pas les octets

> `dad619e` · *Count address lengths in characters*
> dimanche 27 décembre 2026, 15:20 · 2 fichiers, +33 −1 · sur `main`

## Le changement : `Address.php`

`mb_strlen()` remplace `strlen()`. Des villes valides étaient refusées.

---

[← précédent](2026-12-27-1519-compare-uuids-regardless-of-case.md) · [index](README.md) · [suivant →](2026-12-27-1520-refuse-to-load-an-inconsistent-customer-or-cart.md)
