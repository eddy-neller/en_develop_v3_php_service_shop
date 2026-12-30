# Vérifier que l'ancienne image est supprimée

> `decd0ed` · *Test that a product image upload removes the previous one*
> mercredi 16 décembre 2026, 17:10 · 2 fichiers, +49 −3 · sur `main`

## Le changement

Un test envoie deux images : la première doit avoir disparu du stockage. En retirant la suppression, il échoue bien. Avant,
la suite restait verte et le stockage aurait grossi sans fin.

---

[← précédent](2026-12-16-1706-test-that-a-failed-product-image-upload-is-refused-even-with.md) · [index](README.md) · [suivant →](2026-12-16-1723-size-the-upload-limits-on-the-largest-upload-and-answer-413.md)
