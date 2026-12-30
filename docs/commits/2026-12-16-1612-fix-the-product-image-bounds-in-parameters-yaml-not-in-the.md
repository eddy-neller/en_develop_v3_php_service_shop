# Sortir les limites d'image de l'environnement

> `60b26c1` · *Fix the product image bounds in parameters.yaml, not in the environment*
> mercredi 16 décembre 2026, 16:12 · 6 fichiers, +10 −13 · sur `main`

## Le changement

10 Mo, de 200 à 2000 pixels : ces valeurs sont les mêmes partout. Elles sont écrites dans `parameters.yaml`. Dans `.env`,
elles auraient pu différer entre la production et un poste.

---

[← précédent](2026-12-16-1606-inject-image-bounds-and-public-url-as-typed-parameters.md) · [index](README.md) · [suivant →](2026-12-16-1625-remove-dead-mailer-parameters-and-unread-stripe-variables.md)
