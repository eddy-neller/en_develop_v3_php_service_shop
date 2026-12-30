# Partager les verrous entre toutes les copies

> `7198801` · *Share Symfony locks across replicas via Redis*
> lundi 14 septembre 2026, 18:18 · 4 fichiers, +120 −1 · sur `main`

## En bref

Un verrou sert à n'être qu'un seul à faire une chose. Il était rangé dans le dossier temporaire **de chaque
conteneur** : chaque copie avait donc le sien.

## Le changement

`LOCK_DSN` vise maintenant le Redis du service, commun à toutes. Les tests gardent l'ancien mode, qui ne demande pas
Redis. `docs/lock.md` *(nouveau)* l'explique, car rien ne casse visiblement quand on se trompe.

---

[← précédent](2026-09-02-1230-add-varnish-http-cache-invalidation-for-catalog-events.md) · [index](README.md) · [suivant →](2026-09-14-1959-replace-psa-and-fa-git-aliases-with-ps-and-f.md)
