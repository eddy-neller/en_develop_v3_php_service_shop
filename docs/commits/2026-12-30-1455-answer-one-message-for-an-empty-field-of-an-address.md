# Un seul message pour un champ d'adresse vide

> `fb326ba` · *Answer one message for an empty field of an address*
> mercredi 30 décembre 2026, 14:55 · 2 fichiers, +85 −64 · sur `main`

## Le changement : `src/Presentation/Customer/Dto/AddressPostInput.php`

Les deux contraintes de chaque champ obligatoire passent dans `Assert\Sequentially`. Symfony les essaie
alors **l'une après l'autre** et s'arrête à la première qui échoue : un champ vide n'est plus aussi « trop
court ».

```php
#[Assert\Sequentially([
    new Assert\NotBlank(normalizer: 'trim'),
    new Assert\Length(min: 2, max: 100, normalizer: 'trim', …),
])]
```

Le diff paraît long, mais c'est la même transformation sur les huit champs obligatoires. La société, qui
est facultative, n'a qu'une contrainte et ne change pas.

## Les tests

Chaque champ, vide puis fait d'espaces : un seul message, « This value should not be blank ».

---

[← précédent](2026-12-30-1454-find-a-customer-by-an-account-id-in-upper-case.md) · [index](README.md) · [suivant →](2026-12-30-1516-cover-the-catalog-api-case-by-case.md)
