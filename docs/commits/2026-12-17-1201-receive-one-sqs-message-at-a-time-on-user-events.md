# Recevoir un seul message SQS à la fois

> `8f7e6e2` · *Receive one SQS message at a time on user_events*
> jeudi 17 décembre 2026, 12:01 · 4 fichiers, +101 −0 · sur `main`

## En bref

La boutique prenait 9 messages d'avance. Après chaque message traité, le worker se remet à zéro, et cela **remettait les
autres dans la file**. Reçus plus de 5 fois sans être traités, SQS les écartait. Aucune erreur nulle part.

## Le changement : `messenger.yaml`

`buffer_size: 1`. Mesuré : 30 messages sur 30. `UserEventsTransportBufferTest` *(nouveau)* lit cette configuration, car la
file des tests est en mémoire et ne montrerait rien.

---

[← précédent](2026-12-16-1723-size-the-upload-limits-on-the-largest-upload-and-answer-413.md) · [index](README.md) · [suivant →](2026-12-17-1400-measure-coverage-with-pcov-instead-of-xdebug.md)
