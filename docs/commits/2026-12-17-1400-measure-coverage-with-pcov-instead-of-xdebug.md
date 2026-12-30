# Mesurer la couverture avec PCOV

> `879f358` · *Measure coverage with PCOV instead of Xdebug*
> jeudi 17 décembre 2026, 14:00 · 10 fichiers, +35 −35 · sur `main`

## Le changement

Dans Identity, la suite passe de 9,2 à 6 secondes. OPcache est coupé pendant la mesure, car il cachait des lignes. Les deux
outils comptent alors la même chose.

---

[← précédent](2026-12-17-1201-receive-one-sqs-message-at-a-time-on-user-events.md) · [index](README.md) · [suivant →](2026-12-17-1502-add-once-to-the-inbox-and-use-it-in-the-bus-handlers.md)
