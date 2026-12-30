# Effacer les adresses et le panier d'un compte supprimé

> `b96a4bf` · *Erase the addresses and the cart of a deleted account*
> mercredi 30 décembre 2026, 21:07 · 11 fichiers, +127 −4

## En bref

Quand une personne supprime son compte, `service_identity` l'annonce sur le bus. Le shop désactivait alors le
client, et s'arrêtait là. L'administrateur voyait toujours son nom, sa rue et son téléphone, et son panier
restait en base. Plus personne ne pouvait les effacer : le compte n'existait plus.

```text
identity.user.deleted ─→ client désactivé
                         avant : adresses et panier gardés
                         après : adresses et panier effacés, dans la même transaction
```

La fiche client reste, vide et désactivée. Elle sert de repère : si l'annonce de la **création** du compte
arrive en retard, le shop voit que ce compte est déjà supprimé, et ne recrée pas un client actif.

## Fichier par fichier

### `src/Domain/Customer/Model/Customer.php`

`markAccountDeleted()` vide la liste des adresses. La règle est dans le modèle, pas dans le cas d'usage :
aucun chemin ne peut supprimer le compte en oubliant les adresses.

### `DisableCustomerForAccountCommandHandler.php`

Il cherche le panier du client et le supprime, dans la transaction qui enregistre le client. Les deux
partent ensemble, ou aucun.

### `CartRepositoryInterface.php` et `MongoCartRepository.php`

Une méthode `delete()`, écrite comme celle des produits. Jusqu'ici, un panier se vidait mais ne se
supprimait jamais.

### `docs/integration_events.md`

Le tableau des réactions du shop dit ce qui est effacé.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testADeletedAccountLeavesNoAddress` | l'admin ne voit plus d'adresse, que le client ait été actif ou déjà désactivé ; un autre client n'est pas touché |
| `testADeletedAccountLeavesNoCart` | le panier disparaît de la base, celui d'une autre personne reste |
| `testDeletingRemovesThatCartOnly` | la suppression vise un seul panier, et se rejoue sans erreur |
| `DisableCustomerForAccountTest` | sans panier, rien n'est supprimé ; un message reçu deux fois n'écrit rien |

## À retenir

- **Désactiver n'est pas supprimer.** Un client désactivé par un administrateur garde ses adresses et son
  panier : il peut être réactivé.
- Un compte supprimé **avant** ce commit garde ses données : un message déjà traité n'est pas rejoué. La base
  de développement n'en contenait aucun.
- Un worker démarré avant la mise à jour garde l'ancien code en mémoire, et échoue sur ce message. Il faut
  le relancer après un déploiement, comme pour tout changement de code.

---

[← précédent](2026-12-30-2008-cover-the-cart-api-case-by-case.md) · [index](README.md) · [suivant →](2026-12-30-2110-leave-the-cart-untouched-when-the-quantity-is-the-same.md)
