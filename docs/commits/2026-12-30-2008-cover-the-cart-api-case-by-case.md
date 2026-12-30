# Couvrir l'API du panier cas par cas

> `090a9a4` · *Cover the cart API case by case*
> mercredi 30 décembre 2026, 20:08 · 1 fichier, +467 −397

## En bref

Aucun code de production ne change. `CartTest` est réécrit dans le style des autres modules : il compare la
**réponse entière** et le **panier en base**, au lieu de quelques champs.

Chaque test part de deux produits, « Étui » à 19,99 € et « Sangle » à 0,10 €, et d'aucun panier.

## Ce que les tests prouvent

| Cas | Ce qu'il prouve |
|---|---|
| Lire ou vider avant le premier ajout | rien n'est enregistré : le panier naît au premier produit |
| Trois sangles à 0,10 € | le total vaut 0,30, et non 0,30000000000000004 |
| Changer le prix ou le titre d'un produit | le panier suit le catalogue, sans changer de date |
| Supprimer un produit du catalogue | il quitte le panier affiché, et sa ligne se retire encore |
| Ajouter deux fois le même produit | une seule ligne, dont la quantité augmente |
| 99, 98 + 1, 1 + 98, puis un de plus | la limite par ligne tient, avec un message dans les deux langues |
| Quantités et produits refusés | le bon message, et le panier **n'a pas bougé** |
| Visiteur, compte sans client, client désactivé | 401, 404 et 403 sur les cinq routes |
| Deux personnes, le même produit | chacune a son panier |

`refuses()` porte la vérification la plus utile : elle lit le panier en base avant et après chaque refus.

## À retenir

Ces tests décrivent le comportement tel qu'il était. Les trois commits suivants corrigent les défauts trouvés
en chemin, chacun avec ses propres cas.

---

[← précédent](2026-12-30-1550-search-the-catalog-whatever-the-way-a-letter-is-written.md) · [index](README.md) · [suivant →](2026-12-30-2107-erase-the-addresses-and-the-cart-of-a-deleted-account.md)
