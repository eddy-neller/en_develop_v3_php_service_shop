# Interdire au cas d'usage de fabriquer une adresse d'image

> `b2233af` · *Forbid the Application from resolving public file URLs*
> mercredi 16 décembre 2026, 16:04 · 2 fichiers, +18 −0 · sur `main`

## En bref

L'adresse publique dépend de l'installation. Mise dans une réponse gardée en cache, elle survivrait à un changement
d'hébergement. Le cas d'usage ne donne que le **nom** du fichier.

## Le changement

Une règle de plus dans `DependencyRule.php`, vérifiée en l'enfreignant exprès.

---

[← précédent](2026-12-16-1420-fix-the-stale-cqrs-adapter-path-in-the-documentation.md) · [index](README.md) · [suivant →](2026-12-16-1606-inject-image-bounds-and-public-url-as-typed-parameters.md)
