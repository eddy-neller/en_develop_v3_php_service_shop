# Installer la recette de Stripe

> `4aab483` · *Install the stripe/stripe-php recipe*
> jeudi 22 octobre 2026, 08:40 · 2 fichiers, +12 −3 · sur `main`

## Le changement

Symfony Flex reconnaît un bloc de `.env` à son nom exact. Le bloc est donc renommé `stripe/stripe-php` **avant**. Sinon,
Flex aurait ajouté une seconde clé, factice, après la vraie : la dernière gagne.

---

[← précédent](2026-10-22-0839-install-the-stof-doctrine-extensions-bundle-recipe.md) · [index](README.md) · [suivant →](2026-10-22-0913-document-the-contrib-recipes-and-how-to-install-one.md)
