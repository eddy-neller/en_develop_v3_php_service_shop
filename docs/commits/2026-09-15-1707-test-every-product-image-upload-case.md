# Tester chaque cas d'envoi d'image

> `a1b1d07` · *Test every product image upload case*
> mardi 15 septembre 2026, 17:07 · 26 fichiers, +299 −96 · sur `main`

## En bref

| Défaut | Avant | Après |
|---|---|---|
| image de 3 Mo | PHP la refusait à 2 Mo, et l'API répondait « aucun fichier fourni » | la vraie limite, 10 Mo, s'applique |
| image abîmée | « mauvaises dimensions » | « image illisible » |

## Les tests

Chaque limite est testée des deux côtés : 200 × 200 passe, 199 × 200 non. Les envois des tests vont dans `var/test`, loin
des vraies images.

---

[← précédent](2026-09-15-1518-add-a-gitlab-ci-pipeline.md) · [index](README.md) · [suivant →](2026-09-16-1259-add-an-internal-rabbitmq-broker-to-service-shop.md)
