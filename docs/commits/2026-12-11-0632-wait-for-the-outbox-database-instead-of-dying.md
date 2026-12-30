# Attendre la base au lieu de mourir

> `ac7eb37` · *Wait for the outbox database instead of dying*
> vendredi 11 décembre 2026, 06:32 · 8 fichiers, +434 −3 · sur `main`

## En bref

Même défaut que pour le bus (`8e991bc`), mais avec MongoDB : la base revenue, plus rien ne sortait de la boîte d'envoi.

## Le changement

`DatabaseOutageTolerantTransport.php` *(nouveau)* attend de 1 à 30 secondes, puis reprend seul. Une autre erreur, comme un
mot de passe refusé, arrête encore le programme. Un test vérifie qu'il est bien branché dans le vrai conteneur.

---

[← précédent](2026-12-11-0558-let-workers-finish-their-message-when-stopped.md) · [index](README.md) · [suivant →](2026-12-11-0633-plan-waiting-for-rabbitmq-in-the-async-consumer.md)
