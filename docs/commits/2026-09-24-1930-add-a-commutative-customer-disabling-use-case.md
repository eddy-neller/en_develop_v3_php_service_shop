# Désactiver le client d'un compte supprimé

> `6d090ea` · *Add a commutative customer disabling use case*
> jeudi 24 septembre 2026, 19:30 · 3 fichiers, +227 −0 · sur `main`

## En bref

| Situation | Ce qui est fait |
|---|---|
| client actif | désactivé |
| client déjà désactivé | rien |
| **aucun client** | on en crée un, déjà désactivé |

Le troisième cas surprend. La suppression peut arriver **avant** la création. Ce client désactivé est une marque : la
création, en arrivant, la trouve et s'arrête (`e7207e7`). Sans elle, un compte supprimé aurait un client actif.

Un client n'est jamais effacé : ses commandes doivent lui survivre.

---

[← précédent](2026-09-24-1930-add-a-commutative-customer-provisioning-use-case.md) · [index](README.md) · [suivant →](2026-09-28-1734-add-an-inbox-for-already-processed-events.md)
