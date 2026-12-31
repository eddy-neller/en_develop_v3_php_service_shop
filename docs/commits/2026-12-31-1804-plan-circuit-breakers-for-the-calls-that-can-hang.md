# Prévoir une durée limite pour la purge Varnish

> *Plan circuit breakers for the calls that can hang*
> jeudi 31 décembre 2026, 18:04 · 1 fichier, +6 −0

## Le changement

La note « À traiter plus tard » de `docs/query_cache.md` parlait d'une purge Varnish qui échoue, pas d'une
purge qui **attend**. Aucune durée limite n'est déclarée pour le `BAN` : si Varnish accepte la connexion
sans répondre, seul le réglage de PHP (300 s) arrête l'attente, et l'écriture de l'administrateur attend avec
lui. C'est lu dans la configuration, pas encore mesuré.

La note le dit maintenant, et renvoie au plan des circuit breakers (`ARCHITECTURE.md` de `back_php`). La durée
limite passe en premier : un circuit breaker compte des échecs, et un appel qui attend n'en est pas encore un.

Aucun code ne change.

---

[← précédent](2026-12-30-2112-describe-the-cart-routes-by-what-they-do-in-the-api.md) · [index](README.md)
