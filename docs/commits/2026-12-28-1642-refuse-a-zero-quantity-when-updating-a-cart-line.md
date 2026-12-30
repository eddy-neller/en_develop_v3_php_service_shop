# Refuser la quantité zéro sur une ligne du panier

> `4b78312` · *Refuse a zero quantity when updating a cart line*
> lundi 28 décembre 2026, 16:42 · 11 fichiers, +30 −200 · sur `main`

## En bref

`PATCH` avec une quantité de 0 retirait la ligne du panier. Or `DELETE` sur la même adresse fait
exactement cela. Deux façons de supprimer, dont une cachée dans une modification : la seconde disparaît.
La quantité va désormais de 1 à 99, et 0 répond **422**.

## Fichier par fichier

| Fichier | Ce qui change |
|---|---|
| `CartLinePatchInput.php` | `Assert\Range` part de 1 |
| `CartLineQuantityChange` | supprimé : ce Value Object n'existait que pour accepter le zéro |
| `Cart.php` | `updateLine()` disparaît, son contenu utile rejoint `changeLineQuantity()` |
| exceptions, traductions | la fabrique et le message devenus inutiles sont retirés |
| `src/Domain/AGENTS.md` | son exemple cite maintenant `Cart::addLine()`, qui existe encore |

## Ce qui n'a pas changé

`front_react` n'envoyait jamais 0 : pour lui, rien ne change. Supprimer une ligne passe toujours par
`DELETE`.

---

[← précédent](2026-12-28-1559-let-an-admin-reactivate-a-disabled-customer.md) · [index](README.md) · [suivant →](2026-12-28-1645-answer-422-to-a-cart-line-update-without-a-quantity.md)
