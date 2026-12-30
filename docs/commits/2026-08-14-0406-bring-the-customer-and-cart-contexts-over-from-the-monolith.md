# Déplacer les clients et le panier dans la boutique

> `4f768c6` · *Bring the Customer and Cart contexts over from the monolith*
> vendredi 14 août 2026, 04:06 · 181 fichiers, +13702 −23 · sur `main`

## En bref

Deux nouveaux domaines : `Customer` (le client et ses adresses) et `Ordering` (le panier).

## Ce qu'il faut en comprendre

- **Les adresses vivent dans le client.** Elles sont lues et écrites avec lui, dans le même document. « Cinq adresses au
  plus » ou « une seule adresse par défaut » se vérifient donc sans verrou.
- **Le client ne connaît que `userAccountId`.** Le compte appartient à Identity. La boutique n'en garde que
  l'identifiant.
- **`CurrentCustomerResolver`** retrouve le client à partir du jeton, pour toutes les routes `/me`.

---

[← précédent](2026-08-13-1759-add-domain-cqrs-and-state-test-coverage-guards.md) · [index](README.md) · [suivant →](2026-08-17-0354-remove-historical-monolith-references.md)
