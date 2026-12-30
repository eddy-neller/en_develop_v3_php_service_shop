# Refuser de charger des données incohérentes

> `255df21` · *Refuse to load an inconsistent customer or cart*
> dimanche 27 décembre 2026, 15:20 · 4 fichiers, +142 −3

## En bref

Les règles métier sont vérifiées quand on **modifie** un client ou un panier. Mais quand on les relit depuis MongoDB, on faisait
confiance. Or MongoDB n'a pas de contrainte pour dire « une seule adresse par défaut par client ». Une donnée abîmée (script,
correction à la main) serait entrée sans bruit, et l'erreur serait apparue bien plus tard, ailleurs.

La lecture vérifie maintenant, et s'arrête tout de suite.

## Fichier par fichier

### `src/Domain/Customer/Model/Customer.php`

`reconstitute()`, la méthode qui recrée un client depuis la base, contrôle deux choses :

- chaque adresse appartient bien à **ce** client ;
- s'il y a des adresses, **exactement une** est par défaut.

Le plafond du nombre d'adresses n'est volontairement **pas** contrôlé. Le jour où on l'abaissera, les clients qui le dépassent déjà
doivent rester lisibles. C'est la différence entre une règle qui doit toujours être vraie et une limite qu'on peut changer.

### `src/Domain/Ordering/Model/Cart.php`

Un produit ne peut occuper qu'une ligne.

### Le type d'erreur

C'est une `LogicException`, pas une erreur métier : la personne n'a rien fait de mal. Elle donne une erreur 500, et c'est juste. Le
message contient l'identifiant, pour aller voir.

## Les tests

| Cas | Résultat |
|---|---|
| des adresses sans défaut | refus, « 0 found » |
| deux adresses par défaut | refus, « 2 found » |
| l'adresse d'un autre client | refus |
| **plus d'adresses que le plafond** | accepté : c'est le choix ci-dessus |
| deux lignes pour un produit | refus |

## Ce qu'il faut savoir

Un document déjà abîmé en base rendrait maintenant ce client illisible, là où il s'affichait avant. Le commit ne dit pas si les
données existantes ont été vérifiées.

---

[← précédent](2026-12-27-1520-count-address-lengths-in-characters.md) · [index](README.md) · [suivant →](2026-12-27-1520-move-the-category-cycle-rule-into-the-aggregate.md)
