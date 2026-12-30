# Répondre les erreurs en français

> `b56be44` · *Translate the errors into the request language*
> vendredi 25 décembre 2026, 20:57 · 23 fichiers, +541 −31 · sur `main`

## En bref

L'API suit la langue demandée par le navigateur, en anglais ou en français.

## Fichier par fichier

- `translation.yaml` : active les deux langues.
- `TranslatedErrorProvider` traduit le message d'une erreur métier. Pour qu'il soit retrouvé, un message ne contient plus
  sa valeur mais son nom : « au moins `%min%` caractères ».
- `default.vcl` : Varnish réduit la langue à « en » ou « fr ». Sinon il garderait une copie de chaque page par réglage de
  navigateur.
- `ExceptionTranslationsTest` : échoue si une traduction manque ou ne sert plus.

---

[← précédent](2026-12-25-2049-cover-the-whole-infrastructure-layer.md) · [index](README.md) · [suivant →](2026-12-25-2057-translate-the-constraint-messages-of-the-api-into-french.md)
