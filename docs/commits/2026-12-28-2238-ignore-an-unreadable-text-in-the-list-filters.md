# Ignorer un texte illisible dans les filtres de liste

> `1f82c8f` · *Ignore an unreadable text in the list filters*
> lundi 28 décembre 2026, 22:38 · 5 fichiers, +35 −4 · sur `main`

## En bref

`%FF` est un octet qui n'a aucun sens en UTF-8. MongoDB n'accepte que de l'UTF-8 : il lançait une erreur,
et la liste répondait **500**. Une adresse mal recopiée ou un robot suffit à produire ce cas.

Un filtre illisible est maintenant **ignoré** : la liste revient entière, comme pour un filtre vide.

## Le changement

Le même test, `mb_check_encoding($valeur, 'UTF-8')`, aux trois endroits où un texte de l'adresse part
vers la base :

| Fichier | Filtre protégé |
|---|---|
| `MongoProductRepository.php` | `title`, `subtitle`, `description` |
| `TextSearch.php` | la recherche `q`, produits et catégories |
| `MongoCustomerRepository.php` | `userAccountId` |

**Pourquoi pas un 400 ?** Les listes ignorent déjà un tri inconnu ou un filtre vide. Un filtre illisible
suit la même règle.

## Les tests

Un test par liste compare la réponse filtrée à la liste entière, après avoir vérifié que celle-ci **n'est
pas vide** : sans ce contrôle, deux listes vides seraient égales et le test ne prouverait rien.

---

[← précédent](2026-12-28-2236-answer-an-empty-list-for-a-page-beyond-any-integer.md) · [index](README.md) · [suivant →](2026-12-29-1230-accept-a-multipart-field-sent-as-an-array.md)
