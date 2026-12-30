# Séparer le web du worker

> `b7331e2` · *Separate scalable web and worker workloads*
> mercredi 19 août 2026, 18:53 · 23 fichiers, +366 −90 · sur `main`

## En bref

Un conteneur faisait tout. Les pages et les traitements de fond ne grandissent pas au même rythme : ils deviennent deux
conteneurs, avec **la même image**. Une variable, `SUPERVISOR_ROLE`, décide du rôle.

## Fichier par fichier

- `docker-compose.yaml` : décrit le service lui-même. `docker-compose.override.yaml` : ce qui n'existe que sur le poste
  de développement (ports ouverts, code monté).
- `.dockerignore` *(nouveau)* : une couche de 1 Go contenait surtout des journaux.
- `docker/nginx/conf.d/default.conf` : nginx redemande régulièrement l'adresse de `app`. Écrite en dur, elle n'aurait
  été lue qu'une fois, et une seule copie aurait reçu tout le trafic.
- `Makefile` : `make up` lance trois copies de `app`.

---

[← précédent](2026-08-18-0603-centralize-api-test-seeds-by-domain.md) · [index](README.md) · [suivant →](2026-09-02-1230-add-varnish-http-cache-invalidation-for-catalog-events.md)
