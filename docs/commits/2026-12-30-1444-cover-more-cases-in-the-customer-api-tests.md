# Couvrir davantage de cas dans les tests d'API des clients

> `ec7f8af` · *Cover more cases in the customer API tests*
> mercredi 30 décembre 2026, 14:44 · 4 fichiers, +973 −763 · sur `main`

## En bref

Aucun code de production ne change. Les tests d'API des clients et des adresses vérifiaient surtout des
codes de statut et quelques champs. Ils comparent maintenant la **réponse entière** et le **document en
base**.

La différence est concrète : un champ renvoyé en trop, ou une écriture qui n'aurait pas dû se faire,
passait inaperçu.

## Fichier par fichier

### `tests/Presentation/Api/BaseTest.php`

Trois méthodes, prévues pour les modules suivants :

| Méthode | Rôle |
|---|---|
| `send()` | envoie une requête et rend `[statut, réponse entière]` |
| `fails()` | vérifie d'un coup le statut et le message, dans la langue demandée |
| `listed()` | rend la page, le nombre d'éléments et le nombre de pages |

### `AddressTest.php` et `CustomerTest.php`

Réécrits. Les cas couvrent les limites de chaque champ, les filtres, les tris, les pages, les droits,
l'adresse par défaut et les clients désactivés. Les tests « refus » vérifient aussi que **rien n'a été
enregistré**.

### `CustomerTestDataTrait.php`

`stored()` lit le document tel qu'il est en base, `change()` le modifie directement. Les dates de MongoDB y
sont converties en texte : deux objets égaux ne sont pas identiques pour `assertSame()`.

## À retenir

Ces tests ont servi tout de suite : les six commits qui suivent corrigent des défauts des mêmes écrans.

---

[← précédent](2026-12-29-2125-answer-the-usual-message-when-a-product-image-is-not-a-file.md) · [index](README.md) · [suivant →](2026-12-30-1450-answer-409-when-two-writes-take-the-same-value.md)
