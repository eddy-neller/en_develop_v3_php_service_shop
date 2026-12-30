# Mettre la règle « pas de compte » dans le client

> `72813f0` · *Move the no-account rule into Customer::disable()*
> lundi 26 octobre 2026, 18:07 · 5 fichiers, +58 −9 · sur `main`

## Le changement

Un client sans compte ne peut pas être désactivé. `Customer::disable()` le vérifie lui-même et lève
`CustomerWithoutAccountException` *(nouveau)*. Le message et le statut 400 ne changent pas.

---

[← précédent](2026-10-26-1807-add-equals-to-customerstatus.md) · [index](README.md) · [suivant →](2026-10-26-1807-guard-the-tactical-shape-of-domain-classes.md)
