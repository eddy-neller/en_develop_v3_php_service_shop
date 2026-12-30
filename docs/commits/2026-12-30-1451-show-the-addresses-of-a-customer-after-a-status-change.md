# Montrer les adresses d'un client après un changement de statut

> `20ff1f4` · *Show the addresses of a customer after a status change*
> mercredi 30 décembre 2026, 14:51 · 6 fichiers, +23 −25 · sur `main`

## En bref

Désactiver ou réactiver un client renvoie sa fiche. Elle indiquait `nbAddress: 0` et aucune adresse : la
page d'administration affichait donc un client faux juste après l'action. En base, rien n'était perdu.

La cause : trois cas d'usage construisaient la vue, chacun à sa façon, et deux oubliaient les adresses.

## Fichier par fichier

### `src/Application/Customer/ReadModel/CustomerItem.php`

`CustomerItem::withAddresses()` construit la fiche complète, adresses triées de la plus récente à la plus
ancienne. C'est le code qui vivait dans le handler de la fiche, déplacé là où les trois peuvent le partager.

### Ceux qui l'appellent

| Fichier | Ce qui change |
|---|---|
| `ActivateCustomerCommandHandler`, `DisableCustomerCommandHandler` | `withAddresses()` au lieu de `fromCustomer()` |
| `DisplayCustomerQueryHandler` | son tri disparaît, il appelle la même méthode |
| `CustomerPatchProcessor` | `toResource()` au lieu de `toSummaryResource()` : le résumé laissait les adresses de côté |

## Les tests

La réponse du `PATCH` est comparée **en entier** à celle du `GET` qui suit. Si les deux vues divergent un
jour, sur n'importe quel champ, le test le dira.

---

[← précédent](2026-12-30-1450-answer-409-when-two-writes-take-the-same-value.md) · [index](README.md) · [suivant →](2026-12-30-1452-ignore-the-spaces-around-the-fields-of-an-address.md)
