# Lancer la pipeline avant un merge, pas après

> `c97700d` · *Run the pipeline before a merge, not after it*
> mardi 29 décembre 2026, 13:12 · 1 fichier, +9 −0 · sur `main`

## En bref

Une livraison lançait deux pipelines : une sur la branche, une sur `main` après le merge. La seconde
n'apprenait rien. Le merge est une **avance rapide** : `main` reçoit exactement le commit que la branche
vient de tester.

## Le changement : `.gitlab-ci.yml`

```yaml
workflow:
  rules:
    - if: $CI_COMMIT_BRANCH == $CI_DEFAULT_BRANCH && $CI_PIPELINE_SOURCE == "push"
      when: never
    - if: $CI_COMMIT_BRANCH || $CI_COMMIT_TAG
```

GitLab lit ces règles **dans l'ordre** et s'arrête à la première qui correspond : un push sur `main` ne
lance rien, toute autre branche ou tag lance la pipeline. Sur `main`, elle reste lançable à la main
(`glab ci run -b main`), car la source n'est alors plus `push`.

## À retenir

Le raisonnement ne tient que si le merge reste une avance rapide. Avec un commit de merge, `main`
recevrait un code que personne n'a testé, et il faudrait remettre cette pipeline.

---

[← précédent](2026-12-29-1252-refuse-every-invalid-identifier-with-the-same-message.md) · [index](README.md) · [suivant →](2026-12-29-1901-sort-texts-without-their-case-nor-their-accents.md)
