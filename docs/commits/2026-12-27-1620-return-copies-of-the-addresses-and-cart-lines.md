# On ne modifie plus une adresse dans le dos du client

> `70c7740` · *Return copies of the addresses and cart lines*
> dimanche 27 décembre 2026, 16:20 · 7 fichiers, +54 −15

## En bref

Un client garantit une règle : une seule adresse par défaut. Mais il rendait ses **vraies** adresses. N'importe quel code pouvait
donc faire :

```php
$customer->getAddresses()[1]->markAsDefault($now);   // le client n'en sait rien : deux adresses par défaut
```

Il rend maintenant des copies. Les modifier ne change rien au client ; il faut passer par lui.

## Fichier par fichier

### `src/Domain/Customer/Model/Customer.php`

`getAddresses()` et `findAddress()` rendent des clones. En interne, `ownAddress()` donne accès à l'original, et reste privée.

### `src/Domain/Ordering/Model/Cart.php`

Même chose pour `getLines()`.

### `SetDefaultAddressCommandHandler.php`, `UpdateAddressCommandHandler.php` : la conséquence

Ces deux cas d'usage **profitaient** de l'ancien comportement :

```text
Avant   $address = client.findAddress()   → le client la modifie → $address est à jour, par chance
Après   $address est une copie            → elle garderait l'ancienne valeur
```

Ils relisent donc l'adresse **après** la modification. Sans cela, l'API aurait répondu avec l'état d'avant, alors que la base aurait
été correcte : le genre d'erreur qu'on cherche longtemps.

### `src/Domain/AGENTS.md`

La règle est écrite pour les prochains modèles : un agrégat ne rend jamais ses objets internes modifiables.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testChangingAReturnedAddressLeavesTheCustomerUntouched` | modifier la copie ne touche pas le client |
| `testChangingAReturnedLineLeavesTheCartUntouched` | pareil pour le panier |

## Avec le commit précédent

`255df21`, une heure plus tôt, refuse de **charger** un client incohérent. Celui-ci empêche d'en **fabriquer** un par accident. Les deux
ferment la même règle, par ses deux côtés.

---

[← précédent](2026-12-27-1542-name-every-domain-rule-in-an-assert-method.md) · [index](README.md) · [suivant →](2026-12-27-1620-refuse-a-currency-that-is-not-a-three-letter-code.md)
