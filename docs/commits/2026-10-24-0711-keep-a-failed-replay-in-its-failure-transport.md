# Ne pas perdre un message qui échoue deux fois

> `6e28411` · *Keep a failed replay in its failure transport*
> samedi 24 octobre 2026, 07:11 · 6 fichiers, +235 −3 · sur `main`

## En bref

On rejoue un message en échec, et il échoue encore. Messenger l'envoyait dans une autre file d'échec, ou le **supprimait**
s'il venait déjà de la file globale.

## Le changement : `KeepFailedReplayInFailureTransportListener.php` *(nouveau)*

Il renvoie le message dans la file d'où il vient. Déclarer une file comme sa propre file d'échec semble plus simple : c'est
justement le cas où Messenger abandonne.

---

[← précédent](2026-10-24-0711-keep-undecodable-integration-events-in-the-failure-transport.md) · [index](README.md) · [suivant →](2026-10-24-0746-plan-the-cache-purge-tolerance-when-a-dependency-is-down.md)
