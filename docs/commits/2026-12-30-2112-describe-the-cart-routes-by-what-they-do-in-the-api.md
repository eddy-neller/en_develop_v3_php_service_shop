# Décrire les routes du panier par ce qu'elles font

> `c61228f` · *Describe the cart routes by what they do in the API documentation*
> mercredi 30 décembre 2026, 21:12 · 2 fichiers, +88 −10

## En bref

API Platform écrit la documentation tout seul, en supposant que chaque route crée, modifie ou supprime la
ressource. Pour le panier, c'est faux : ses routes agissent sur les **produits** qu'il contient.

| Route | Avant | Après |
|---|---|---|
| `GET /cart` | Retrieves a ShopCart resource | Shows the cart of the current customer |
| `POST /cart/items` | Creates a ShopCart resource | Adds a product to the cart |
| `PATCH /cart/items/{productId}` | Updates the ShopCart resource | Changes the quantity of a product of the cart |
| `DELETE /cart/items/{productId}` | Removes the ShopCart resource | Removes a product from the cart |
| `DELETE /cart` | Removes the ShopCart resource | Empties the cart |

`productId` était présenté comme l'identifiant du panier, et le 404 « produit introuvable » de l'ajout
n'était pas annoncé.

## Fichier par fichier

### `src/Presentation/Ordering/ApiResource/CartResource.php`

Seuls des textes changent. Le 404 de l'ajout est le seul écrit à la main, avec le format de l'erreur :
API Platform n'en ajoute pas sur un `POST`. Pour les autres routes il le fait déjà, et le réécrire ferait
perdre ce format.

### `OpenApiSchemaTest.php`

Un test vérifie les statuts annoncés, le format du 404 et la description de `productId`. La lecture du
document est sortie dans `document()`, pour servir aux deux usages.

## Ce qui n'a pas changé

Les réponses de l'API sont les mêmes. Le front n'a rien à adapter.

---

[← précédent](2026-12-30-2110-leave-the-cart-untouched-when-the-quantity-is-the-same.md) · [index](README.md) · [suivant →](2026-12-31-1804-plan-circuit-breakers-for-the-calls-that-can-hang.md)
