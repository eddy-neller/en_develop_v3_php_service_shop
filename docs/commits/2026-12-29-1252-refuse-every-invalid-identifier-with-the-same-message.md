# Refuser tout identifiant invalide avec le même message

> `e93e0af` · *Refuse every invalid identifier with the same message*
> mardi 29 décembre 2026, 12:52 · 6 fichiers, +25 −3 · sur `main`

## En bref

Un UUID porte un numéro de version. Le Domain accepte les versions 1 à 5, la validation de Symfony
acceptait aussi 6 à 8. Un identifiant de version 7 passait donc le premier contrôle, échouait au second, et
le client recevait un message citant une classe PHP. Les deux contrôles acceptent maintenant la même chose.

## Fichier par fichier

| Fichier | Ce qui change |
|---|---|
| `src/Presentation/RouteRequirements.php` | la constante `UUID_VERSIONS`, à côté du motif des adresses |
| `CustomerPostInput.php`, `CartLinePostInput.php` | `Assert\Uuid(versions: RouteRequirements::UUID_VERSIONS)` |
| `src/Presentation/AGENTS.md` | la règle, et le cas d'un identifiant facultatif : `Assert\Uuid` ignore une chaîne vide, il faut aussi `NotBlank(allowNull: true)` |

Le message du commit cite « Invalid PartnerOwnerId » : c'est l'exemple de `service_community`, où le
même correctif a été fait. Ici, les champs touchés sont le compte d'un client et le produit d'une ligne.

## Les tests

Un cas par champ, avec un UUID de version 7 : 422 et « This value is not a valid UUID ».

---

[← précédent](2026-12-29-1250-sort-on-several-fields-in-the-order-of-the-request.md) · [index](README.md) · [suivant →](2026-12-29-1312-run-the-pipeline-before-a-merge-not-after-it.md)
