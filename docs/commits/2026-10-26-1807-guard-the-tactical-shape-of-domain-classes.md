# Vérifier la forme des classes du métier

> `ee40804` · *Guard the tactical shape of Domain classes*
> lundi 26 octobre 2026, 18:07 · 4 fichiers, +350 −2 · sur `main`

## En bref

`DomainConventionTest` *(nouveau)* lit les classes et refuse celles qui sortent des règles.

| Classe | Règle |
|---|---|
| objet-valeur | ne change jamais, se compare par sa valeur |
| agrégat | pas de `setXxx()` public |
| événement | ne change jamais, porte un identifiant |
| toutes | ne lisent pas l'heure elles-mêmes |

Son premier passage avait trouvé les trois défauts corrigés juste avant.

---

[← précédent](2026-10-26-1807-move-the-no-account-rule-into-customer-disable.md) · [index](README.md) · [suivant →](2026-10-28-1150-remove-the-unused-configinterface-port.md)
