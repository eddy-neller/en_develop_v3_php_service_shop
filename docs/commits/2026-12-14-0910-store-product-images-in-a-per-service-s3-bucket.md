# Les images de produits quittent le disque

> `97d00d9` · *Store product images in a per-service S3 bucket*
> lundi 14 décembre 2026, 09:10 · 22 fichiers, +846 −238

## En bref

`app` reçoit l'image, `nginx` la sert. Ce sont **deux conteneurs, donc deux disques**. En développement, un dossier partagé cachait le
problème ; ailleurs, l'image envoyée répondait 404, dès une seule instance.

```text
Avant   app écrit sur son disque           nginx cherche sur le sien → 404
Après   app → bucket S3 du service ← nginx (développement) ou CDN (production)
```

Le domaine n'a pas bougé : le port `ProductImageStorageInterface` existait déjà, seule sa réalisation change.

## Fichier par fichier

### `S3ProductImageStorage.php` *(nouveau, remplace `ProductImageStorage`)*

- Nom tiré au hasard, jamais réécrit. Une image peut donc être gardée **un an** en cache (`immutable`) : la changer change son nom.
- L'envoi raté fait échouer la demande. L'effacement raté est seulement journalisé : il a lieu après l'enregistrement, et ne doit pas
  annuler un travail réussi. Il reste au pire une image orpheline.

### `BoundedS3ClientFactory.php` *(nouveau)* : la durée limitée

Sans limite, PHP attendrait 300 secondes un S3 muet. Quelques administrateurs suffiraient à bloquer tous les processus. La limite est
de 30 secondes, essais compris.

Elle répare aussi un piège : la bibliothèque ne réessaie d'elle-même **que si on ne lui fournit pas de client HTTP**. Symfony lui en
fournit un automatiquement, et les trois nouveaux essais disparaissaient sans bruit. Ils sont remis explicitement.

### `docker-compose.override.yaml`

Un émulateur S3, sur le réseau **privé** du service : aucun autre ne peut lire ses images. Il n'est pas dans `aws_local`, car `app`
aurait dû rejoindre le bus.

### `docker/nginx/dev.d/product-images.conf` *(nouveau)*

Il garde la même adresse publique qu'avant. Seule la lecture est transmise : l'émulateur ne vérifie aucun droit, et un effacement
envoyé de l'extérieur serait passé.

### `ProductFixtures.php`

Les images de démonstration sont envoyées sous un nom **stable** : recharger les données ne multiplie pas les fichiers.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `S3ProductImageStorageTest` | la requête réellement émise : adresse, type, durée de cache |
| `S3ClientWiringTest` | le vrai client est bien limité à 30 s |
| `InMemoryProductImageStorage` | aucune autre suite n'a besoin de S3 |

Sans le second, on pourrait retirer la fabrique de la configuration sans qu'aucun test ne le voie.

## Mesuré

Émulateur arrêté : l'envoi échoue en 7 secondes, l'ancienne image reste, le catalogue et `/health` répondent.

Le même travail a été fait côté identité pour les avatars (`172916c`).

---

[← précédent](2026-12-11-0753-keep-the-async-consumer-alive-through-a-broker-outage.md) · [index](README.md) · [suivant →](2026-12-14-0910-version-assets-and-drop-the-disk-upload-leftovers-skip-ci.md)
