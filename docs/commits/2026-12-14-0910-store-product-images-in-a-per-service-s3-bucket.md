# Ranger les images de produits dans un stockage S3

> `97d00d9` · *Store product images in a per-service S3 bucket*
> lundi 14 décembre 2026, 09:10 · 22 fichiers, +846 −238 · sur `main`

## En bref

`app` enregistrait l'image sur son disque. nginx, dans un autre conteneur, a le sien : l'image n'existait pas pour lui. Cela
marchait en développement seulement, parce que les deux partageaient le dossier.

## Fichier par fichier

- **`S3ProductImageStorage.php`** *(nouveau)* : écrit et supprime dans l'espace de stockage de la boutique.
- **`BoundedS3ClientFactory.php`** *(nouveau)* : 30 secondes au plus par appel, nouveaux essais compris.
- **`docker-compose.override.yaml`** : un émulateur S3, sur le réseau privé de la boutique.
- **`docker/nginx/dev.d/product-images.conf`** *(nouveau)* : en développement, nginx va chercher l'image. L'adresse
  publique ne change pas.
- **`docs/image_storage.md`** *(nouveau)*.

Les tests utilisent un double en mémoire.

---

[← précédent](2026-12-11-0753-keep-the-async-consumer-alive-through-a-broker-outage.md) · [index](README.md) · [suivant →](2026-12-14-0910-version-assets-and-drop-the-disk-upload-leftovers-skip-ci.md)
