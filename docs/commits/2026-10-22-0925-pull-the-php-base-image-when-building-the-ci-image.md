# Repartir d'une image PHP à jour pour la CI

> `d6bd0f6` · *Pull the PHP base image when building the CI image*
> jeudi 22 octobre 2026, 09:25 · 2 fichiers, +10 −1 · sur `main`

## En bref

L'image de la CI n'est reconstruite qu'à la main. Dès qu'une version de PHP corrige une faille, l'installation échoue
sur GitLab et passe en local.

## Le changement

`make ci-image` télécharge toujours la dernière base (`--pull`). `AGENTS.md` décrit le symptôme.

---

[← précédent](2026-10-22-0913-document-the-contrib-recipes-and-how-to-install-one.md) · [index](README.md) · [suivant →](2026-10-23-0333-keep-the-user-events-consumer-alive-while-the-bus-is-down.md)
