# Commits expliqués — service_shop

Un fichier par commit : le problème de départ, ce qui change fichier par fichier, ce que les tests
prouvent, et le piège à connaître. À lire dans l'ordre : beaucoup de commits s'appuient sur le précédent.

Chaque page décrit le code **au moment du commit**. Pour l'état actuel, le code et `AGENTS.md` font foi.

**(b)** : commit de la branche `chore/catalog-api-tests`, pas encore sur `main` au 30/12/2026. Un
rebase changerait son hash, pas son contenu.

## Semaine du 28 décembre 2026

### Lundi 28 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 15:06 | [Un PATCH peut effacer la société d'une adresse](2026-12-28-1506-let-a-patch-clear-the-company-of-an-address.md) `d5078ab` | « null » était lu comme « ne rien changer ». |
| 15:16 | [Un PATCH peut effacer la description d'une catégorie](2026-12-28-1516-let-a-patch-clear-the-description-of-a-category.md) `1cacd38` | Même défaut et même remède que pour la société d'une adresse. |
| 15:59 | [Un admin peut réactiver un client désactivé](2026-12-28-1559-let-an-admin-reactivate-a-disabled-customer.md) `dd2e5ea` | Sauf si son compte a été supprimé : là, le refus est définitif. |
| 16:42 | [Refuser la quantité zéro sur une ligne du panier](2026-12-28-1642-refuse-a-zero-quantity-when-updating-a-cart-line.md) `4b78312` | Zéro supprimait la ligne, ce que DELETE fait déjà. |
| 16:45 | [Répondre 422 quand la quantité manque](2026-12-28-1645-answer-422-to-a-cart-line-update-without-a-quantity.md) `aaf1065` | Un corps vide faisait répondre 500. |
| 17:25 | [Citer une règle métier qui existe encore](2026-12-28-1725-quote-a-business-rule-that-still-exists-in-the-agents-files.md) `c4026e1` | Documentation : l'exemple parlait de la quantité 0. |
| 17:59 | [Nommer le bon schéma de sécurité OpenAPI](2026-12-28-1759-name-the-right-openapi-security-scheme-in-the-docs.md) `8227e45` | Documentation : c'est `JWT`, pas `ApiKeyAuth`. |
| 18:27 | [Décrire les réponses de l'API dans le schéma OpenAPI](2026-12-28-1827-describe-the-api-responses-in-the-openapi-schema.md) `ec278a0` | Le front peut comparer ses données de test à l'API réelle. |
| 22:36 | [Une page démesurée rend une liste vide, et non une erreur 500](2026-12-28-2236-answer-an-empty-list-for-a-page-beyond-any-integer.md) `94452bb` | Le calcul du décalage dépassait un entier. |
| 22:38 | [Ignorer un texte illisible dans les filtres de liste](2026-12-28-2238-ignore-an-unreadable-text-in-the-list-filters.md) `1f82c8f` | « ?title=%FF » n'est pas du texte valide : MongoDB le refusait, et l'API répondait 500. |

### Mardi 29 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 12:30 | [Accepter un champ de formulaire envoyé en tableau](2026-12-29-1230-accept-a-multipart-field-sent-as-an-array.md) `ec6e0be` | « champ[clé]=valeur » faisait répondre 500 à l'envoi d'image. |
| 12:31 | [Expliquer pourquoi un titre sans lettre ni chiffre est refusé](2026-12-29-1231-explain-why-a-title-without-letter-or-digit-is-refused.md) `c6d7e3a` | Le message parlait d'un « slug vide », un champ que personne ne saisit. |
| 12:50 | [Trier dans l'ordre des champs demandés](2026-12-29-1250-sort-on-several-fields-in-the-order-of-the-request.md) `468dc6f` | Le serveur suivait l'ordre de sa propre liste. |
| 12:52 | [Refuser tout identifiant invalide avec le même message](2026-12-29-1252-refuse-every-invalid-identifier-with-the-same-message.md) `e93e0af` | Certains passaient la validation et ressortaient avec le nom d'une classe interne. |
| 13:12 | [Lancer la pipeline avant un merge, pas après](2026-12-29-1312-run-the-pipeline-before-a-merge-not-after-it.md) `c97700d` | Une seule pipeline par livraison, celle de la branche. |
| 19:01 | [Trier les textes sans la casse ni les accents](2026-12-29-1901-sort-texts-without-their-case-nor-their-accents.md) `f10d3ea` | « anneau » et « Étui » passaient après « Tapis ». |
| 21:24 | [Ne laisser aucune image orpheline après des envois simultanés](2026-12-29-2124-leave-no-product-image-behind-when-several-are-sent-at-once.md) `150725c` | Huit envois à la fois laissaient cinq fichiers que rien ne supprimait. |
| 21:25 | [Répondre comme d'habitude quand l'image n'est pas un fichier](2026-12-29-2125-answer-the-usual-message-when-a-product-image-is-not-a-file.md) `a784bc0` | Un texte à la place du fichier citait une classe de Symfony. |

### Mercredi 30 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 14:44 | [Couvrir davantage de cas dans les tests d'API des clients](2026-12-30-1444-cover-more-cases-in-the-customer-api-tests.md) `ec7f8af` | Tests seulement : réponses entières, limites, droits, adresse par défaut. |
| 14:50 | [Répondre 409 quand deux écritures prennent la même valeur](2026-12-30-1450-answer-409-when-two-writes-take-the-same-value.md) `eea8eef` | Deux créations identiques envoyées ensemble répondaient 500. |
| 14:51 | [Montrer les adresses d'un client après un changement de statut](2026-12-30-1451-show-the-addresses-of-a-customer-after-a-status-change.md) `20ff1f4` | La réponse annonçait zéro adresse, quel que soit le client. |
| 14:52 | [Ignorer les espaces autour des champs d'une adresse](2026-12-30-1452-ignore-the-spaces-around-the-fields-of-an-address.md) `a0d9e8e` | Ils ne sont pas enregistrés, ils ne doivent donc pas compter. |
| 14:53 | [Départager les adresses ajoutées dans la même seconde](2026-12-30-1453-sort-the-addresses-added-in-the-same-second.md) `b372db0` | Le tri comparait des dates arrondies à la seconde. |
| 14:54 | [Trouver un client par un identifiant en majuscules](2026-12-30-1454-find-a-customer-by-an-account-id-in-upper-case.md) `6dd4735` | Le filtre de l'admin ne trouvait rien pour un identifiant collé en majuscules. |
| 14:55 | [Un seul message pour un champ d'adresse vide](2026-12-30-1455-answer-one-message-for-an-empty-field-of-an-address.md) `fb326ba` | Il en donnait deux : « ne doit pas être vide » et « au moins 2 caractères ». |
| 15:16 | [Couvrir l'API du catalogue cas par cas](2026-12-30-1516-cover-the-catalog-api-case-by-case.md) `2a42804` (b) | Tests seulement : réponses entières, filtres, refus, compteurs de produits. |
| 15:36 | [Protéger le catalogue des écritures simultanées](2026-12-30-1536-protect-the-catalog-from-simultaneous-writes.md) `1e68565` (b) | Une écriture devancée par une autre est rejouée toute seule. |
| 15:39 | [Refuser un prix au-dessus d'un million d'euros](2026-12-30-1539-refuse-a-product-price-above-a-million-euros.md) `8bbb768` (b) | Un prix démesuré était enregistré comme 0 euro. |
| 15:40 | [Ignorer les espaces autour des champs du catalogue](2026-12-30-1540-ignore-the-spaces-around-the-fields-of-the-catalog.md) `4b19fba` (b) | Même règle que pour les adresses. |
| 15:41 | [Un seul message pour un champ vide du catalogue](2026-12-30-1541-answer-one-message-for-an-empty-field-of-the-catalog.md) `0eb6c7f` (b) | Même règle que pour les adresses. |
| 15:48 | [Lire le filtre « parent » comme le filtre « catégorie »](2026-12-30-1548-read-the-parent-filter-like-the-category-filter.md) `7f0918e` (b) | Deux filtres du même genre, lus de deux façons. |
| 15:49 | [Retirer le tri des produits par titre de catégorie](2026-12-30-1549-remove-the-product-sort-by-category-title.md) `5e980a4` (b) | L'API le documentait, mais il n'a jamais rien fait. |
| 15:50 | [Chercher dans le catalogue quelle que soit l'écriture d'une lettre](2026-12-30-1550-search-the-catalog-whatever-the-way-a-letter-is-written.md) `38f038f` (b) | « velo », « vélo » et « œ » / « oe » se trouvent entre eux. |
