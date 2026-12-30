# Ignorer les espaces autour des champs d'une adresse

> `a0d9e8e` · *Ignore the spaces around the fields of an address*
> mercredi 30 décembre 2026, 14:52 · 3 fichiers, +33 −9 · sur `main`

## En bref

Les espaces au début et à la fin sont retirés à l'enregistrement, mais la validation passait avant et les
comptait. Deux effets :

- un nom de 100 caractères suivi d'une espace était refusé, « trop long » ;
- un champ fait d'espaces passait la validation, puis échouait plus loin avec un message qui ne nommait pas
  le champ et mélangeait anglais et français.

## Le changement : `AddressPostInput.php` et `AddressPatchInput.php`

`normalizer: 'trim'` sur chaque `NotBlank` et chaque `Length`. La contrainte retire les espaces **pour
mesurer**, sans modifier la valeur : le nettoyage reste fait au même endroit qu'avant.

## Les tests

| Cas | Ce qu'il prouve |
|---|---|
| Textes les plus longs, entourés d'espaces | acceptés, et enregistrés sans les espaces |
| `' a '` | trop court : une seule lettre compte |
| Société faite d'espaces, champs faits d'espaces au `PATCH` | refus qui nomme le champ |

---

[← précédent](2026-12-30-1451-show-the-addresses-of-a-customer-after-a-status-change.md) · [index](README.md) · [suivant →](2026-12-30-1453-sort-the-addresses-added-in-the-same-second.md)
