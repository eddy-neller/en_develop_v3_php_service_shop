# Tester toutes les images qu'on peut envoyer

> `a1b1d07` · *Test every product image upload case*
> mardi 15 septembre 2026, 17:07 · 26 fichiers, +299 −96

## En bref

Le service annonce accepter des images de produit jusqu'à 10 Mio. En écrivant les tests, un défaut est apparu :

```text
image de 5 Mo → PHP refuse au-delà de 2 Mo → le service croit que rien n'a été envoyé
             → « No product image file provided. »
```

La règle des 10 Mio était écrite, testée à part, et **impossible à atteindre** en vrai.

## Fichier par fichier

### `docker/app/php-fpm/php.ini`

`upload_max_filesize` et `post_max_size` sont relevés au-dessus de la limite métier. La règle : la limite technique doit toujours être
la plus haute, pour que ce soit le service qui réponde, avec un message juste.

Les deux valeurs choisies ici (50 M et 25 M) sont larges, et pas dans un ordre logique. Elles sont reprises proprement dans `d7ff249`.

### `InvalidProductImageException.php`, `NativeProductImageValidator.php`

Un fichier abîmé recevait « dimensions invalides », ce qui envoyait chercher au mauvais endroit. Il a maintenant son message :
« n'est pas une image lisible ».

### `config/services.yaml`

En test, les images vont dans `var/test/`. Avant, elles se mélangeaient à celles du développeur.

### `tests/Presentation/Api/BaseTest.php`

Il fabrique les images dont les tests ont besoin. Le plus astucieux : pour obtenir un JPEG d'un **poids exact**, il ajoute des
commentaires invisibles dans le fichier. L'image reste valable, seul son poids change. Cela évite de garder des fichiers de 10 Mo
dans le dépôt.

## Les tests

| Acceptées | Refusées |
|---|---|
| JPEG, PNG, WebP | GIF, SVG, PDF, texte renommé en `.jpg` |
| 200 et 2 000 pixels pile | 199 et 2 001 pixels, largeur **et** hauteur |
| 10 Mio pile | un octet de plus |
| un PNG nommé `.jpg` | fichier vide, JPEG coupé |

Tester la limite **pile** et **juste après** est ce qui rend ces cas utiles : une comparaison `<` au lieu de `<=` serait vue.

---

[← précédent](2026-09-15-1518-add-a-gitlab-ci-pipeline.md) · [index](README.md) · [suivant →](2026-09-16-1259-add-an-internal-rabbitmq-broker-to-service-shop.md)
