# Ranger les événements reçus par service émetteur

> `5adc0cd` · *Refactor the integration events into an Identity layout [skip ci]*
> mardi 15 décembre 2026, 15:23 · 26 fichiers, +90 −73 · sur `main`

## Le changement

```text
Event/Integration/Identity/
  Message/   ce que dit le contrat
  Handler/   ce qui agit
  Fallback/  ce qu'on acquitte ou qu'on met de côté
Event/Inbox/ les messages déjà traités
```

---

[← précédent](2026-12-14-1327-stop-declaring-make-variables-as-phony-targets-skip-ci.md) · [index](README.md) · [suivant →](2026-12-15-1923-throw-symfonys-accessdeniedexception-from-the-me-trait.md)
