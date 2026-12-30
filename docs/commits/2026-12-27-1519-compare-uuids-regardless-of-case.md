# Comparer les identifiants sans tenir compte des majuscules

> `ad53f4e` · *Compare UUIDs regardless of case*
> dimanche 27 décembre 2026, 15:19 · 2 fichiers, +21 −2 · sur `main`

## Le changement : `Uuid.php`

L'identifiant est mis en minuscules. Sans cela, `ABC…` et `abc…` passaient pour deux personnes, et une règle comme « pas
soi-même » se contournait. Un retour à la ligne final est aussi refusé.

---

[← précédent](2026-12-25-2057-translate-the-constraint-messages-of-the-api-into-french.md) · [index](README.md) · [suivant →](2026-12-27-1520-count-address-lengths-in-characters.md)
