# Retirer cron du worker

> `c735d92` · *Remove cron from the worker image*
> lundi 14 septembre 2026, 20:44 · 6 fichiers, +18 −41 · sur `main`

## En bref

Le worker existe en plusieurs copies. Une tâche planifiée posée là se lancerait **une fois par copie**.

## Le changement

Le paquet, sa table et son programme sont supprimés. La documentation dit où mettre une future tâche : dans un conteneur
unique, à part.

---

[← précédent](2026-09-14-1959-replace-psa-and-fa-git-aliases-with-ps-and-f.md) · [index](README.md) · [suivant →](2026-09-14-2200-align-the-health-route-with-service-identity.md)
