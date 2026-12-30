# Répondre 400 à un corps mal formé

> `8a624cd` · *Map serializer errors to 400 instead of 500*
> vendredi 11 décembre 2026, 05:08 · 5 fichiers, +87 −18 · sur `main`

## En bref

`"price": "abc"` n'est pas une panne du serveur, c'est une erreur du client.

## Le changement : `api_platform.yaml`

La liste `exception_to_status` **remplace** celle d'API Platform, elle ne la complète pas. En la déclarant, on avait effacé
les réponses par défaut. Deux lignes les remettent.

---

[← précédent](2026-12-11-0335-size-nginx-and-varnish-for-cache-tags.md) · [index](README.md) · [suivant →](2026-12-11-0533-publish-dev-storage-ports-on-loopback-only.md)
