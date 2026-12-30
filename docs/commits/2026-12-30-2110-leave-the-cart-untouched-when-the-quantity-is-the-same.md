# Ne pas toucher au panier quand la quantité est la même

> `38d895e` · *Leave the cart untouched when the quantity is the same*
> mercredi 30 décembre 2026, 21:10 · 5 fichiers, +67 −3

## En bref

Renvoyer la quantité déjà enregistrée changeait la date du panier, réécrivait ses lignes et publiait un
événement « quantité changée ». Rien n'avait pourtant changé. Vider un panier déjà vide, lui, ne faisait
déjà rien : la même règle s'applique maintenant ici.

## Fichier par fichier

### `src/Domain/Ordering/Model/Cart.php`

`changeLineQuantity()` compare la quantité demandée à celle de la ligne, et s'arrête si elles sont égales :
ni date, ni événement.

### `UpdateCartLineCommandHandler.php`

Le modèle seul ne suffisait pas. Enregistrer un panier **réécrit toutes ses lignes**, même identiques, et
MongoDB y voit une modification : le numéro de version passait de 1 à 2. Le cas d'usage regarde donc si le
panier a produit un événement. Aucun événement : il n'enregistre rien.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `CartTest` (domaine) | aucun événement, et la date d'avant |
| `UpdateCartLineTest` | `save()` n'est jamais appelé |
| `CartTest` (API) | réponse 200 avec le panier, et le document en base est identique, version comprise |

C'est le dernier qui a montré que corriger le modèle ne suffisait pas.

---

[← précédent](2026-12-30-2107-erase-the-addresses-and-the-cart-of-a-deleted-account.md) · [index](README.md) · [suivant →](2026-12-30-2112-describe-the-cart-routes-by-what-they-do-in-the-api.md)
