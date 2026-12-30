# Aligner la route de santé sur celle d'Identity

> `f776bab` · *Align the health route with service_identity*
> lundi 14 septembre 2026, 22:00 · 7 fichiers, +166 −65 · sur `main`

## En bref

`GET /health` répond « l'application démarre ». Elle n'interroge ni la base ni Redis : une panne de la base ne doit pas
faire redémarrer des serveurs sains.

## Le changement

`HealthController.php` *(nouveau)* ajoute `Cache-Control: no-store`. Sans lui, Varnish pourrait garder un « tout va
bien » périmé. Des suites de tests sont aussi renommées d'après leur domaine.

---

[← précédent](2026-09-14-2044-remove-cron-from-the-worker-image.md) · [index](README.md) · [suivant →](2026-09-14-2316-return-401-instead-of-500-for-malformed-jwt-claims.md)
