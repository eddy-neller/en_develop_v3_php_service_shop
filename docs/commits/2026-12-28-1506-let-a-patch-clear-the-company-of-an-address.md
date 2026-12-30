# Un PATCH peut effacer la société d'une adresse

> `d5078ab` · *Let a PATCH clear the company of an address*
> lundi 28 décembre 2026, 15:06 · 8 fichiers, +119 −7 · sur `main`

## En bref

Pour retirer la société d'une adresse, un client envoie `{"company": null}`. L'API répondait 200 et
gardait l'ancienne valeur : elle ne distinguait pas « le champ est absent » de « le champ vaut null ».

```text
{}                    champ absent   → on garde           (inchangé)
{"company": null}     champ à null   → on efface          (avant : on gardait)
{"company": "ACME"}   champ rempli   → on remplace        (inchangé)
```

## Fichier par fichier

### `src/Presentation/Customer/Dto/AddressPatchInput.php`

La propriété `$company` perd sa valeur par défaut. En PHP, une propriété typée sans valeur par défaut
reste « non initialisée » tant que personne ne l'écrit. Un champ absent du corps la laisse donc dans cet
état, alors qu'un `null` envoyé l'écrit. C'est tout ce qui permet de distinguer les deux cas.

### `…/State/Address/AddressPatchProcessor.php`

Il pose la question avec `ReflectionProperty::isInitialized()` : lire directement une propriété non
initialisée lèverait une erreur.

### `UpdateAddressCommand` et son handler

La commande reçoit `companyProvided`, et le handler choisit : `companyProvided ? company : valeur actuelle`.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| unitaire, en trois étapes | remplacer, ne rien envoyer, effacer |
| API | relit l'adresse par un `GET` : la réponse du `PATCH` seule ne prouverait pas l'enregistrement |
| processor | absent et `null` donnent bien deux commandes différentes |

## À retenir

Le piège vaut pour tout champ **facultatif** modifié par `PATCH`. Remettre `= null` par défaut sur la
propriété suffit à ramener le défaut, et seuls ces tests le verraient.

---

[← précédent](2026-12-27-1702-document-how-to-tighten-a-value-object-limit.md) · [index](README.md) · [suivant →](2026-12-28-1516-let-a-patch-clear-the-description-of-a-category.md)
