# Accorder les limites d'envoi

> `d7ff249` · *Size the upload limits on the largest upload, and answer 413 in JSON*
> mercredi 16 décembre 2026, 17:23 · 5 fichiers, +190 −3 · sur `main`

## En bref

| Fichier envoyé | Réponse |
|---|---|
| jusqu'à 10 Mo | accepté |
| un peu plus de 10 Mo | 422, avec la limite exacte |
| plus de 12 Mo | 413, en JSON ; PHP n'est pas dérangé |

## Fichier par fichier

- `nginx.conf` et `php.ini` : 12 Mo tous les deux. Si PHP acceptait moins que nginx, il viderait la requête et le client
  lirait « fichier absent ».
- `default.conf` : la réponse 413 prend la forme des autres erreurs.
- `UploadLimitsTest.php` *(nouveau)* : vérifie que ces valeurs restent accordées.

---

[← précédent](2026-12-16-1710-test-that-a-product-image-upload-removes-the-previous-one.md) · [index](README.md) · [suivant →](2026-12-17-1201-receive-one-sqs-message-at-a-time-on-user-events.md)
