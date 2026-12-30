# Corriger cinq failles connues dans les dépendances

> `45c28d4` · *Bump the dependencies carrying security advisories*
> jeudi 22 octobre 2026, 06:49 · 1 fichier, +75 −74 · sur `main`

## En bref

La plus sérieuse n'était pas dans MongoDB mais dans `symfony/http-foundation` : un en-tête `Cache-Control` bien choisi
pouvait bloquer le serveur. N'importe qui pouvait l'envoyer.

`composer audit` ne signale plus rien.

---

[← précédent](2026-10-21-0825-document-what-this-service-tolerates-from-the-publisher.md) · [index](README.md) · [suivant →](2026-10-22-0743-accept-the-nbproductcommand-doctrine-access-as-an-exception.md)
