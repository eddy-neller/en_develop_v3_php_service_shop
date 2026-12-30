# Supprimer un groupe de champs sans effet

> `879635d` · *Remove AdminGroup and the RoleSet constants*
> mercredi 2 décembre 2026, 06:48 · 10 fichiers, +19 −157 · sur `main`

## Le changement

`AdminGroup` ajoutait un groupe de champs réservés à l'administrateur, mais plus aucun champ ne le portait. `RoleSet` ne
servait plus qu'à écrire `'ROLE_ADMIN'` : le texte est maintenant écrit en clair. L'API ne dépend plus de
l'infrastructure, et l'exception prévue dans `f17ec4c` disparaît.

---

[← précédent](2026-10-28-1538-add-the-first-dated-architecture-audit.md) · [index](README.md) · [suivant →](2026-12-02-0648-drop-write-groups-from-the-shop-api-resources.md)
