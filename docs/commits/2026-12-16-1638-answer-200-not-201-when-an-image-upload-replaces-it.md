# Répondre 200 au remplacement d'une image

> `6333b14` · *Answer 200, not 201, when an image upload replaces it*
> mercredi 16 décembre 2026, 16:38 · 2 fichiers, +4 −2 · sur `main`

## Le changement : `ProductResource.php`

Rien n'est créé, l'image est remplacée. Un client qui attendait exactement 201 doit être adapté.

---

[← précédent](2026-12-16-1625-check-which-variables-belong-in-the-environment.md) · [index](README.md) · [suivant →](2026-12-16-1706-test-that-a-failed-product-image-upload-is-refused-even-with.md)
