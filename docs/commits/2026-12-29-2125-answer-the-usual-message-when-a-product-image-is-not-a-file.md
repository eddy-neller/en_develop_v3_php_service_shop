# Répondre comme d'habitude quand l'image n'est pas un fichier

> `a784bc0` · *Answer the usual message when a product image is not a file*
> mardi 29 décembre 2026, 21:25 · 2 fichiers, +32 −1 · sur `main`

## En bref

Envoyer `imageFile=product.jpg` (un texte, pas un fichier) donnait un message avec le nom d'une classe PHP.
Le message n'était que le symptôme. Faute de reconnaître un fichier, le code laissait le mécanisme général
de Symfony **construire l'objet à partir de la requête**, y compris d'un chemin sur le serveur.

## Le changement : `…/Denormalizer/UploadedFileDenormalizer.php`

La question posée change, et c'est tout le correctif :

| | Avant | Après |
|---|---|---|
| Quand s'occupe-t-il d'un champ ? | quand la **valeur** est un fichier | quand le **type attendu** est un fichier |
| Que fait-il d'autre chose ? | il laisse passer au suivant | il refuse |

`supportsDenormalization()` regarde donc `$type`, et `denormalize()` lance l'exception que Symfony utilise
pour une donnée du mauvais type : l'API répond **400**, « The input data is misformatted ».

## Les tests

Quatre cas : un nom de fichier, un texte vide, une liste, et un objet décrivant un fichier **du serveur**
(`/var/www/composer.json`). Le dernier est le plus important : il vérifie qu'une requête ne peut pas faire
lire un fichier qu'elle n'a pas envoyé.

---

[← précédent](2026-12-29-2124-leave-no-product-image-behind-when-several-are-sent-at-once.md) · [index](README.md) · [suivant →](2026-12-30-1444-cover-more-cases-in-the-customer-api-tests.md)
