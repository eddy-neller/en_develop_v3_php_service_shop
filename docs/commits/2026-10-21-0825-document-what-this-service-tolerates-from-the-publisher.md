# Écrire ce que la boutique tolère d'Identity

> `c181192` · *Document what this service tolerates from the publisher*
> mercredi 21 octobre 2026, 08:25 · 2 fichiers, +58 −3 · sur `main`

## Le changement

Trois tolérances laissent Identity évoluer seul : un champ de plus, un type de plus, une version de plus. La première
n'avait aucun test, elle a maintenant `testItIgnoresFieldsItDoesNotKnow`.

La documentation corrige aussi une affirmation fausse : si Identity casse le format, les tests des deux services restent
verts. Seule une vérification de bout en bout le montre.

---

[← précédent](2026-10-20-0228-consume-the-user-events-queue.md) · [index](README.md) · [suivant →](2026-10-22-0649-bump-the-dependencies-carrying-security-advisories.md)
