# Mettre à jour API Platform 4.4 et Symfony 7.4.21

> `81ff638` · *Update dependencies to API Platform 4.4 and Symfony 7.4.21*
> jeudi 22 octobre 2026, 08:31 · 4 fichiers, +982 −836 · sur `main`

## Le changement

- `composer.lock` : aussi Doctrine, PHPUnit, PHPStan et Rector.
- `rector.php` : deux règles disparues sont retirées.
- `Makefile` : `make cu` vide maintenant le cache de test, qui restait périmé.

---

[← précédent](2026-10-22-0743-accept-the-nbproductcommand-doctrine-access-as-an-exception.md) · [index](README.md) · [suivant →](2026-10-22-0837-update-the-symfony-framework-bundle-recipe.md)
