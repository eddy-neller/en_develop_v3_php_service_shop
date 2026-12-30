# Préparer les données de test domaine par domaine

> `204f9fe` · *Centralize API test seeds by domain*
> mardi 18 août 2026, 06:03 · 23 fichiers, +549 −286 · sur `main`

## Le changement

`BaseTest.php` contenait les données de tous les tests d'API. Chaque domaine a maintenant les siennes
(`CategoryTestDataSeeder`, `ProductTestDataSeeder`, `CustomerTestDataSeeder`).

Deux autres changements dans le même commit : la pile Docker est renommée, et nginx rejoint le réseau de la passerelle.
La base et Redis n'y vont pas : c'est ce qui les protège des autres services.

---

[← précédent](2026-08-17-0506-migrate-categories-to-gedmo-materialized-path.md) · [index](README.md) · [suivant →](2026-08-19-1853-separate-scalable-web-and-worker-workloads.md)
