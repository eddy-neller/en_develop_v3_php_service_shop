# Traduire les messages d'Identity

> `ab80034` · *Translate the identity user events contract*
> mardi 20 octobre 2026, 01:38 · 7 fichiers, +526 −0 · sur `main`

## En bref

Identity publie du JSON. Aucune classe n'est partagée. Cette traduction est le seul endroit de la boutique qui
connaisse ce format.

## Fichier par fichier

- `UserIntegrationEventSerializer.php` *(nouveau)* : lit le JSON et choisit une classe.
- Une classe par type : `UserRegistered…`, `UserCreatedByAdmin…`, `UserDeletedIntegrationEvent` *(nouvelles)*.

| Message reçu | Ce qui se passe |
|---|---|
| type connu | traité |
| type inconnu, ou version plus récente | noté dans le journal, puis acquitté |
| message cassé | une erreur |

## À retenir

Le deuxième cas laisse Identity ajouter un type sans attendre la boutique.

---

[← précédent](2026-10-20-0050-split-messenger-events-by-provenance.md) · [index](README.md) · [suivant →](2026-10-20-0228-consume-the-user-events-queue.md)
