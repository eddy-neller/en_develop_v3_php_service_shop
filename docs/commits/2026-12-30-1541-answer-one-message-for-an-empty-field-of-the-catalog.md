# Un seul message pour un champ vide du catalogue

> `0eb6c7f` · *Answer one message for an empty field of the catalog*
> mercredi 30 décembre 2026, 15:41 · 4 fichiers, +48 −32 · branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12

## Le changement : `CategoryPostInput.php` et `ProductPostInput.php`

`Assert\Sequentially` autour de `NotBlank` et `Length`, comme pour les adresses (`fb326ba`) : la longueur
n'est vérifiée que si le champ contient quelque chose. Un titre vide donne un message, plus deux.

Les DTO de modification ne changent pas : ils n'ont pas de `NotBlank`, donc jamais de second message.

## Les tests

Titre, sous-titre et description, vides puis faits d'espaces : « This value should not be blank », seul.

---

[← précédent](2026-12-30-1540-ignore-the-spaces-around-the-fields-of-the-catalog.md) · [index](README.md) · [suivant →](2026-12-30-1548-read-the-parent-filter-like-the-category-filter.md)
