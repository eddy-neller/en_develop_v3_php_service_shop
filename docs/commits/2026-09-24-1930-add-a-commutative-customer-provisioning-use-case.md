# Créer un client quand un compte naît

> `e7207e7` · *Add a commutative customer provisioning use case*
> jeudi 24 septembre 2026, 19:30 · 3 fichiers, +214 −0 · sur `main`

## En bref

Le bus prévient la boutique qu'un compte a été créé. Il peut livrer un message **deux fois**, ou **dans le désordre**. Le
code doit supporter les deux.

## Le changement : `ProvisionCustomerForAccountCommandHandler.php` *(nouveau)*

Une seule règle : si un client existe déjà pour ce compte, on s'arrête. Même s'il est désactivé, car il l'est peut-être
parce que le compte a été supprimé entre-temps.

Deux messages au même instant passent tous les deux ce contrôle. L'index unique de la base arrête alors le second.

---

[← précédent](2026-09-16-1259-move-the-stripe-client-to-service-shop.md) · [index](README.md) · [suivant →](2026-09-24-1930-add-a-commutative-customer-disabling-use-case.md)
