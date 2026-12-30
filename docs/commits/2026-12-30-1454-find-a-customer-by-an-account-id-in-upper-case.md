# Trouver un client par un identifiant en majuscules

> `6dd4735` · *Find a customer by an account id in upper case*
> mercredi 30 décembre 2026, 14:54 · 2 fichiers, +3 −1 · sur `main`

## Le changement : `MongoCustomerRepository.php`

`strtolower()` sur le filtre `userAccountId`. Les identifiants sont enregistrés en minuscules et MongoDB
compare à la lettre près. Or un client peut être **créé** avec un identifiant en majuscules, puisque le
Domain le met en minuscules : le filtre était donc plus strict que la création.

## Les tests

Une ligne ajoutée au test du filtre : le même identifiant en majuscules rend le même client.

---

[← précédent](2026-12-30-1453-sort-the-addresses-added-in-the-same-second.md) · [index](README.md) · [suivant →](2026-12-30-1455-answer-one-message-for-an-empty-field-of-an-address.md)
