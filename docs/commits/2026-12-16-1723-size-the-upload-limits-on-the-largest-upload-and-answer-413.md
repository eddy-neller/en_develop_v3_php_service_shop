# Des limites d'envoi cohérentes, et une erreur lisible

> `d7ff249` · *Size the upload limits on the largest upload, and answer 413 in JSON*
> mercredi 16 décembre 2026, 17:23 · 5 fichiers, +190 −3

## En bref

Un fichier envoyé passe par plusieurs portes, chacune avec sa limite. Elles avaient été choisies séparément :

| Porte | Avant | Après |
|---|---|---|
| Kong | aucune | aucune |
| nginx | 20 M | **12 M** |
| PHP | 25 M et 50 M | **12 M** |
| le service | 10 Mio | 10 Mio |

L'ordre décide du message que lit la personne. L'idée : 10 Mio est la **vraie** règle, 12 M est la règle de transport, juste au-dessus.

- Entre 10 et 12 : le service répond 422 et donne la limite exacte.
- Au-delà de 12 : nginx répond 413, et PHP ne voit rien passer.

## Fichier par fichier

### `docker/nginx/nginx.conf` et `php.ini`

Les deux valeurs sont égales, et c'est voulu. Si PHP était plus bas, il **viderait** une demande que nginx a acceptée, et la personne
lirait « aucun fichier », ce qui est faux.

### `docker/nginx/conf.d/default.conf`

nginx répondait avec sa propre page HTML, qu'aucun client de l'API ne sait lire. Il répond maintenant dans la même forme que toutes
les autres erreurs :

```json
{ "title": "An error occurred", "detail": "The request body exceeds 12 MiB.", "status": 413 }
```

### `tests/Environment/UploadLimitsTest.php` *(nouveau)*

Les tests d'API n'empruntent ni nginx ni PHP-FPM. Celui-ci lit donc directement les fichiers de configuration :

| Vérification | Ce qu'elle empêche |
|---|---|
| PHP au moins égal à nginx | « aucun fichier » à tort |
| un octet au-dessus de la règle atteint le service | un 413 à la place du bon message |
| pas de limite démesurée | revenir à 20 M sans raison |
| le message annonce la vraie limite | un texte qui ne suivrait pas |

Quatre modifications volontaires ont été essayées, et toutes sont détectées.

## À savoir

Augmenter la règle métier demandera de changer aussi ces deux fichiers. Le test le rappellera.

---

[← précédent](2026-12-16-1710-test-that-a-product-image-upload-removes-the-previous-one.md) · [index](README.md) · [suivant →](2026-12-17-1201-receive-one-sqs-message-at-a-time-on-user-events.md)
