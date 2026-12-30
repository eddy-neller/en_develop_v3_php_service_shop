# N'accepter qu'une adresse d'API pour désigner un parent

> `4865274` · *Drop write groups from the shop API resources*
> mercredi 2 décembre 2026, 06:48 · 5 fichiers, +23 −18 · sur `main`

## En bref

Pour rattacher une catégorie, il faut envoyer `"parent": "/api/shop/categories/…"`. L'API acceptait aussi
`{"parent": {"id": …}}`, et répondait 500 si l'`id` manquait.

## Le changement

La cause : un groupe d'écriture posé sur `CategoryResource`. Les groupes d'écriture ne vivent plus que sur les classes
d'entrée. L'administration envoyait déjà la bonne forme.

---

[← précédent](2026-12-02-0648-remove-admingroup-and-the-roleset-constants.md) · [index](README.md) · [suivant →](2026-12-02-0648-move-cartlineresource-to-dto-as-cartlineoutput.md)
