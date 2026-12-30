# Attendre RabbitMQ au lieu de mourir

> `2d500a4` · *Keep the async consumer alive through a broker outage*
> vendredi 11 décembre 2026, 07:53 · 7 fichiers, +495 −25 · sur `main`

## Le changement

`BrokerOutageTolerantTransport.php` *(nouveau)* : même principe que pour la base et le bus. Mesuré en réel : 300 secondes de
panne, le programme a tenu et repris après 15 essais.

---

[← précédent](2026-12-11-0709-record-the-measured-async-consumer-outage.md) · [index](README.md) · [suivant →](2026-12-14-0910-store-product-images-in-a-per-service-s3-bucket.md)
