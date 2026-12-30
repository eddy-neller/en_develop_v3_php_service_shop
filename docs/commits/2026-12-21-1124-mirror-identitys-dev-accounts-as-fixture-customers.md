# Donner un client aux comptes de démonstration

> `b1053a7` · *Mirror identity's dev accounts as fixture customers*
> lundi 21 décembre 2026, 11:24 · 1 fichier, +34 −6 · sur `main`

## Le changement : `CustomerFixtures.php`

Les données de démonstration n'envoient rien sur le bus. La boutique écrit donc elle-même ses clients, avec les
**mêmes identifiants** que dans Identity. Si l'un change là-bas, il faut le changer ici.

---

[← précédent](2026-12-19-1057-say-module-not-context-for-a-folder-of-src-domain.md) · [index](README.md) · [suivant →](2026-12-22-1119-stop-grumphp-from-waiting-for-an-answer-on-a-fixable-failure.md)
