# Réagir aux comptes créés et supprimés

> `bf683eb` · *Consume the user events queue*
> mardi 20 octobre 2026, 02:28 · 19 fichiers, +1083 −16 · sur `main`

## En bref

```text
Identity publie → file SQS de la boutique → worker → cas d'usage → client créé
```

## Fichier par fichier

- `ProvisionCustomerOnUserCreatedHandler.php`, `DisableCustomerOnUserDeletedHandler.php` *(nouveaux)* : traduisent un
  fait en commande, puis le notent dans l'inbox.
- `messenger.yaml` : la file, que la boutique **ne crée pas** elle-même. Sa file d'échec est locale.
- `docker-compose.override.yaml` : seul le worker rejoint le réseau du bus.
- `.env.test` : en test, la file est en mémoire. Aucun test ne dépend du bus.

---

[← précédent](2026-10-20-0138-translate-the-identity-user-events-contract.md) · [index](README.md) · [suivant →](2026-10-21-0825-document-what-this-service-tolerates-from-the-publisher.md)
