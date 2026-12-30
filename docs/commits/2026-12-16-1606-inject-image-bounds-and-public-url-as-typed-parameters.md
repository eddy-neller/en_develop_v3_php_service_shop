# Recevoir les réglages d'image déjà typés

> `9af8d72` · *Inject image bounds and public URL as typed parameters*
> mercredi 16 décembre 2026, 16:06 · 4 fichiers, +21 −29 · sur `main`

## Le changement

Les classes d'images reçoivent directement leurs valeurs. Un réglage manquant échoue à la construction du conteneur, et non
au premier envoi d'image.

---

[← précédent](2026-12-16-1604-forbid-the-application-from-resolving-public-file-urls.md) · [index](README.md) · [suivant →](2026-12-16-1612-fix-the-product-image-bounds-in-parameters-yaml-not-in-the.md)
