# Rendre des copies des adresses et des lignes

> `70c7740` · *Return copies of the addresses and cart lines*
> dimanche 27 décembre 2026, 16:20 · 7 fichiers, +54 −15 · sur `main`

## En bref

`getAddresses()` rendait les vrais objets. Les modifier contournait les règles du client, comme « une seule adresse par
défaut ».

## Le changement

`Customer` et `Cart` rendent des copies. Deux cas d'usage comptaient sur l'ancien comportement : ils relisent l'adresse
après l'avoir changée.

---

[← précédent](2026-12-27-1542-name-every-domain-rule-in-an-assert-method.md) · [index](README.md) · [suivant →](2026-12-27-1620-refuse-a-currency-that-is-not-a-three-letter-code.md)
