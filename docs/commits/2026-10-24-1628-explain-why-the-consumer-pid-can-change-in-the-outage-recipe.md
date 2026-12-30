# Expliquer pourquoi le programme redémarre au retour du bus

> `2925c5e` · *Explain why the consumer PID can change in the outage recipe*
> samedi 24 octobre 2026, 16:28 · 1 fichier, +32 −2 · sur `main`

## Le changement

Pendant la panne, le programme reste le même. Au retour, il peut redémarrer quelques fois : l'émulateur répond avant
d'avoir recréé la file. Cela n'arrive qu'en développement. `docs/integration_events.md` dit quand comparer.

---

[← précédent](2026-10-24-0938-name-service-identity-instead-of-the-old-api.md) · [index](README.md) · [suivant →](2026-10-26-0703-fix-the-stale-catalog-resource-paths-in-the-documentation.md)
