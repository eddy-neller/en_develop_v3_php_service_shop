# Vérifier le code sur GitLab

> `f8d52e4` · *Add a GitLab CI pipeline*
> mardi 15 septembre 2026, 15:18 · 5 fichiers, +137 −4 · sur `main`

## Fichier par fichier

- `.gitlab-ci.yml` *(nouveau)* : les travaux.
- `docker/app/Dockerfile` : une étape `ci`, bâtie sur la même base que l'image déployée. Les tests tournent donc avec
  les mêmes extensions PHP.
- `.gitlab/mongodb-replica-set.php` *(nouveau)* : prépare MongoDB et **attend** qu'il accepte les écritures. En local,
  Docker s'en charge ; GitLab n'a pas cet équivalent.

---

[← précédent](2026-09-15-1518-version-the-images-used-by-api-tests.md) · [index](README.md) · [suivant →](2026-09-15-1707-test-every-product-image-upload-case.md)
