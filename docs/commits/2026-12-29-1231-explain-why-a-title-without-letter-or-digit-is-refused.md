# Expliquer pourquoi un titre sans lettre ni chiffre est refusé

> `c6d7e3a` · *Explain why a title without letter or digit is refused*
> mardi 29 décembre 2026, 12:31 · 8 fichiers, +74 −1 · sur `main`

## En bref

Le slug est la version du titre qui va dans une adresse : « Écran 27 pouces ! » donne `ecran-27-pouces`.
Un titre comme « !!! » ou « 🎉🎉🎉 » donne un slug vide. Il était déjà refusé, mais avec un message sur le
slug : l'admin ne pouvait pas deviner qu'il s'agissait de son titre.

Le message dit maintenant « Le titre doit contenir au moins une lettre ou un chiffre ».

## Fichier par fichier

| Fichier | Ce qui change |
|---|---|
| `InvalidSlugException.php` | une fabrique `nothingToSlug()`, dont le message parle du titre |
| `SymfonySlugGenerator.php` | il la lance quand le slug obtenu est vide |
| `translations/exceptions.fr.yaml` | la traduction |
| `phpunit.dist.xml`, `AGENTS.md`, `src/Infrastructure/AGENTS.md` | la suite `infra.adapter.slug` |

**Pourquoi dans le générateur ?** C'est le seul endroit qui connaît à la fois le titre d'origine et le
slug obtenu. `Slug::fromString()` ne voit qu'un texte vide, sans savoir d'où il vient.

## Les tests

`SymfonySlugGeneratorTest` *(nouveau)* couvre la ponctuation, les émojis et les espaces insécables, plus un
témoin : un titre normal donne bien son slug. Un cas d'API vérifie le 422 et le message.

---

[← précédent](2026-12-29-1230-accept-a-multipart-field-sent-as-an-array.md) · [index](README.md) · [suivant →](2026-12-29-1250-sort-on-several-fields-in-the-order-of-the-request.md)
