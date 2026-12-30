# Une base éteinte fait attendre l'outbox

> `ac7eb37` · *Wait for the outbox database instead of dying*
> vendredi 11 décembre 2026, 06:32 · 8 fichiers, +434 −3

## En bref

Une panne de MongoDB tuait le worker qui publie les événements. Au bout d'environ quatre minutes, Supervisor renonçait. La base
revenait, l'API marchait, et **plus aucun événement ne partait**, sans rien d'affiché. Le contrôle d'autonomie l'avait relevé en
octobre.

C'est le remède de `8e991bc`, appliqué à une autre dépendance.

## Fichier par fichier

### `DatabaseOutageTolerantTransport.php` *(nouveau)*

Il s'enroule autour du transport `domain_events`, attend de 1 à 30 secondes, et répond « aucun message ».

Toute la finesse est de savoir **ce qui est une panne** :

| Erreur | Décision |
|---|---|
| aucun serveur joignable, connexion coupée | attendre |
| serveur qui s'arrête, nouveau serveur principal pas encore élu | attendre |
| **identifiants refusés** | mourir |
| droits insuffisants | mourir |

La troisième ligne est un piège : pour le pilote MongoDB, un mot de passe faux **est** une erreur de connexion. Sans vérification à
part, un worker mal configuré attendrait pour toujours en silence. Elle est donc testée en premier.

Rien à remettre à zéro ici, contrairement au bus : la lecture est immédiate, et le pilote rouvre ses connexions seul.

### `messenger-worker.conf`

Seul le commentaire change. Les vingt essais ne servent plus qu'aux vraies erreurs de démarrage.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| quatre formes de panne, relevées en arrêtant vraiment MongoDB | on attend |
| attentes `1, 2, 4, 8, 16, 30, 30` | elles doublent, plafonnées |
| `testItLetsAnyOtherDatabaseFailureThrough` | mot de passe et droits : on meurt |
| `testItKeepsEveryCapability…` | `messenger:stats` et `messenger:failed:*` marchent encore |
| `DatabaseOutageTolerantTransportWiringTest` | l'emballage est bien branché |

Le dernier compte autant que les autres : les tests ordinaires fabriquent l'objet à la main, et resteraient verts si la configuration
l'oubliait.

---

[← précédent](2026-12-11-0558-let-workers-finish-their-message-when-stopped.md) · [index](README.md) · [suivant →](2026-12-11-0633-plan-waiting-for-rabbitmq-in-the-async-consumer.md)
