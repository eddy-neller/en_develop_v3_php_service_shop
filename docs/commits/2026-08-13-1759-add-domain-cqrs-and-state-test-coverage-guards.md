# Exiger un test pour chaque classe du métier

> `fab0110` · *Add domain, CQRS and state test coverage guards*
> jeudi 13 août 2026, 17:59 · 16 fichiers, +764 −11 · sur `main`

## En bref

Trois tests parcourent le code au lieu de tester un comportement. Ils échouent dès qu'une classe arrive sans son test.

| Garde-fou *(nouveau)* | Ce qu'il exige |
|---|---|
| `DomainTestCoverageTest` | un test par modèle et par valeur du Domain |
| `HandlerConventionTest` | des noms de handlers conformes, dont dépend l'aiguillage des messages |
| `StateTestCoverageTest` | un test par classe d'entrée de l'API |

Ils ont tout de suite trouvé trois oublis : `Money`, `Slug` et `Uuid`.

## Au passage

`ProductRepositoryInterface::findByIds()` lit plusieurs produits d'un coup. Le panier, au commit suivant, en a besoin.

---

[← précédent](2026-08-13-0558-publish-catalog-domain-events-through-a-mongodb-outbox.md) · [index](README.md) · [suivant →](2026-08-14-0406-bring-the-customer-and-cart-contexts-over-from-the-monolith.md)
