# Refuser de charger un client ou un panier incohérent

> `255df21` · *Refuse to load an inconsistent customer or cart*
> dimanche 27 décembre 2026, 15:20 · 4 fichiers, +142 −3 · sur `main`

## Le changement

À la lecture, `Customer` vérifie que ses adresses sont à lui et qu'une seule est par défaut. `Cart` vérifie qu'un produit
n'a qu'une ligne.

Le maximum d'adresses n'est **pas** vérifié ici : le baisser un jour rendrait illisibles des clients existants.

---

[← précédent](2026-12-27-1520-count-address-lengths-in-characters.md) · [index](README.md) · [suivant →](2026-12-27-1520-move-the-category-cycle-rule-into-the-aggregate.md)
