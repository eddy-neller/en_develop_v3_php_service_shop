# Un admin peut réactiver un client désactivé

> `dd2e5ea` · *Let an admin reactivate a disabled customer*
> lundi 28 décembre 2026, 15:59 · 21 fichiers, +461 −26 · sur `main`

## En bref

L'admin pouvait désactiver un client, jamais le réactiver : le `PATCH` n'acceptait que le statut 2. La
méthode `Customer::activate()` existait, mais personne ne l'appelait.

L'ouvrir sans précaution aurait créé un défaut. Un client est aussi désactivé quand **son compte est
supprimé** côté identity. Celui-là ne doit pas revenir : plus personne ne peut se connecter avec.

```text
désactivé par un admin      → réactivable
compte supprimé             → jamais réactivable → 409
```

Le statut seul ne permettait pas de distinguer les deux. L'agrégat retient donc maintenant **pourquoi**.

## Fichier par fichier

### `src/Domain/Customer/Model/Customer.php`

- `accountDeleted` : le compte a été supprimé.
- `markAccountDeleted()` le note, même si le client était déjà désactivé. Dans ce cas, il ne publie pas
  d'événement : rien n'a changé pour les autres.
- `activate()` refuse avec `CustomerAccountDeletedException` (409).
- `reconstitute()` refuse un client actif dont le compte est supprimé : un tel état en base serait une
  corruption, autant le voir tout de suite.

### `ActivateCustomerCommand` et son handler *(nouveaux)*

Le pendant de `DisableCustomer`. Le processor du `PATCH` choisit la commande par un `match` sur le statut.

### `DisableCustomerForAccountCommandHandler`

Le handler de l'événement « compte supprimé » s'arrêtait si le client était déjà désactivé. Un client
désactivé par un admin **puis** supprimé n'aurait donc jamais été marqué. Il s'arrête maintenant sur
`isAccountDeleted()`.

### Persistance et API

Le champ Mongo vaut `false` par défaut : les documents enregistrés avant restent lisibles. L'API expose
`accountDeleted`, pour que l'admin sache d'avance que la réactivation sera refusée.

## À retenir

Les clients dont le compte a été supprimé **avant** ce commit n'ont pas la marque : leur document dit
`false`. Rien dans le commit ne les rattrape.

---

[← précédent](2026-12-28-1516-let-a-patch-clear-the-description-of-a-category.md) · [index](README.md) · [suivant →](2026-12-28-1642-refuse-a-zero-quantity-when-updating-a-cart-line.md)
