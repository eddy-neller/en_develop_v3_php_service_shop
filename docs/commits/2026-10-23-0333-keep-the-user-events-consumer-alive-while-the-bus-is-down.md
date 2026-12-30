# Un bus éteint fait attendre, il ne tue plus

> `8e991bc` · *Keep the user_events consumer alive while the bus is down*
> vendredi 23 octobre 2026, 03:33 · 7 fichiers, +460 −10

## En bref

Le worker lit une file distante. Quand elle ne répondait pas, il mourait. Supervisor le relançait, cinquante fois, puis **abandonnait** :

```text
Avant   panne > 20 min → worker arrêté définitivement, même quand le bus revient
Après   panne           → attend 1 s, 2 s, 4 s… 30 s au plus → reprend seul
```

Une panne temporaire devenait un arrêt permanent, et il fallait le remarquer pour relancer à la main.

## Fichier par fichier

### `BusOutageTolerantTransport.php` *(nouveau)*

Il s'enroule autour du transport existant. En cas de panne, il attend puis répond « aucun message ». Pour le worker, tout va bien.

**Il ne pardonne que les pannes.** Réseau coupé, erreur du serveur, trop de demandes : on attend. File inexistante, droits refusés :
l'erreur remonte et le worker meurt. Attendre ne réglerait rien, et le silence cacherait une mauvaise configuration.

**Le piège du générateur** :

```php
$envelopes = iterator_to_array($this->inner->get(), false);
```

Appeler `get()` n'interroge rien ; la demande part quand on **parcourt** le résultat. Un `try` autour du seul appel n'aurait rien
attrapé, et le worker serait mort comme avant. Il faut donc parcourir ici, dans le `try`.

**Le piège des capacités.** Messenger regarde quelles interfaces le transport implémente : compter les messages, le fermer… Un
emballage qui en oublierait une la ferait disparaître sans erreur. Les six sont reprises.

### `messenger-worker.conf`

Les cinquante essais restent, mais pour les vraies erreurs de démarrage.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| quatre formes de panne | on attend |
| erreur **pendant le parcours** | le piège du générateur est évité |
| attentes `1, 2, 4, 8, 16, 30, 30` | elles doublent, avec un plafond |
| retour du bus | les attentes repartent à 1 s |
| autre erreur | elle remonte, sans attendre : c'est le témoin |

## Mesuré

Bus éteint plus de cinq minutes : le même processus a survécu, et un client a été créé 4 secondes après une annonce.

## Ce qui restait à découvrir

Une coupure **sans réponse** ne levait aucune erreur. C'est l'objet de `6a0ca40`, le lendemain.

---

[← précédent](2026-10-22-0925-pull-the-php-base-image-when-building-the-ci-image.md) · [index](README.md) · [suivant →](2026-10-24-0711-keep-undecodable-integration-events-in-the-failure-transport.md)
