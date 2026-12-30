# Écrire une seule fois « vérifier, agir, noter »

> `a3f3ed9` · *Add once() to the inbox and use it in the bus handlers*
> jeudi 17 décembre 2026, 15:02 · 10 fichiers, +178 −85 · sur `main`

## En bref

Chaque handler répétait ces trois étapes. Noter **avant** d'agir, et une panne entre les deux ferait passer pour traité un
message qui ne l'est pas.

## Le changement

`ProcessedEventLedger::once()` détient cet ordre, et il est testé avec MongoDB. Les deux handlers l'utilisent.

---

[← précédent](2026-12-17-1400-measure-coverage-with-pcov-instead-of-xdebug.md) · [index](README.md) · [suivant →](2026-12-17-1816-move-the-messenger-routing-above-the-transports.md)
