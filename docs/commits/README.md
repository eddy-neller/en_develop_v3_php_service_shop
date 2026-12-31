# Commits expliqués — service_shop

Un fichier par commit : le problème de départ, ce qui change fichier par fichier, ce que les
tests prouvent, et le piège à connaître. À lire dans l'ordre : beaucoup de commits s'appuient sur le précédent.

Chaque page décrit le code **au moment du commit**. Pour l'état actuel, le code et `AGENTS.md` font foi.

| Mois | Commits |
|---|---|
| [Août 2026](#août-2026) | 9 |
| [Septembre 2026](#septembre-2026) | 18 |
| [Octobre 2026](#octobre-2026) | 35 |
| [Décembre 2026](#décembre-2026) | 105 |

## Août 2026

### Lundi 10 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 19:07 | [Créer le service boutique](2026-08-10-1907-initial-commit.md) `7eb3068` | Un service qui sait vérifier un jeton, et rien d'autre pour l'instant. |

### Mercredi 12 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 03:42 | [Le catalogue part dans son propre service](2026-08-12-0342-extraction-du-bounded-context-shop-en-service-autonome.md) `af128a8` | Même règles métier, autre base : MongoDB remplace PostgreSQL sans que le domaine le voie. |

### Jeudi 13 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 05:58 | [Annoncer les changements du catalogue sans en perdre](2026-08-13-0558-publish-catalog-domain-events-through-a-mongodb-outbox.md) `0bb0b94` | L'événement est écrit dans la même transaction que le produit, puis traité par un worker. |
| 17:59 | [Exiger un test pour chaque classe du métier](2026-08-13-1759-add-domain-cqrs-and-state-test-coverage-guards.md) `fab0110` | Trois garde-fous cités par la documentation n'existaient pas. |

### Vendredi 14 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 04:06 | [Déplacer les clients et le panier dans la boutique](2026-08-14-0406-bring-the-customer-and-cart-contexts-over-from-the-monolith.md) `4f768c6` | La fin du déménagement. |

### Lundi 17 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 03:54 | [Retirer les références à l'ancienne application](2026-08-17-0354-remove-historical-monolith-references.md) `7373fc2` | Des commentaires, aucun effet. |
| 05:06 | [Confier l'arbre des catégories à Gedmo](2026-08-17-0506-migrate-categories-to-gedmo-materialized-path.md) `2c09e38` | Une bibliothèque remplace un calcul écrit à la main. |

### Mardi 18 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 06:03 | [Préparer les données de test domaine par domaine](2026-08-18-0603-centralize-api-test-seeds-by-domain.md) `204f9fe` | Un fichier de 200 lignes pour tout le monde. |

### Mercredi 19 août 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 18:53 | [Une image, deux rôles, plusieurs instances](2026-08-19-1853-separate-scalable-web-and-worker-workloads.md) `b7331e2` | Le web et le worker se multiplient séparément, et l'image de production ne contient plus d'outils de développement. |

## Septembre 2026

### Mercredi 2 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 12:30 | [Un cache devant le catalogue, vidé au bon moment](2026-09-02-1230-add-varnish-http-cache-invalidation-for-catalog-events.md) `02e06f2` | Varnish sert les pages publiques sans réveiller PHP, et un changement de produit les périme aussitôt. |

### Lundi 14 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 18:18 | [Partager les verrous entre toutes les copies](2026-09-14-1818-share-symfony-locks-across-replicas-via-redis.md) `7198801` | Deux copies prenaient le même verrou en même temps. |
| 19:59 | [Suivre les nouveaux raccourcis Git](2026-09-14-1959-replace-psa-and-fa-git-aliases-with-ps-and-f.md) `6c0ff87` | Un seul dépôt distant : GitLab. |
| 20:44 | [Retirer cron du worker](2026-09-14-2044-remove-cron-from-the-worker-image.md) `c735d92` | Il tournait sans aucune tâche. |
| 22:00 | [Aligner la route de santé sur celle d'Identity](2026-09-14-2200-align-the-health-route-with-service-identity.md) `f776bab` | Et lui donner enfin un test. |
| 23:16 | [Un jeton mal formé répond 401, plus 500](2026-09-14-2316-return-401-instead-of-500-for-malformed-jwt-claims.md) `7d96542` | Un jeton bien signé mais au contenu inattendu est refusé, au lieu de faire planter la demande. |
| 23:16 | [Vérifier qu'un faux jeton est refusé](2026-09-14-2316-add-jwt-validation-tests-on-a-protected-route.md) `e25dd11` | Une vraie route protégée reçoit des jetons expirés, modifiés ou non signés. |
| 23:16 | [Supprimer la route « ping »](2026-09-14-2316-remove-the-ping-endpoint.md) `88ffd92` | Elle avait fini de servir. |

### Mardi 15 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 13:20 | [Refuser l'accès à un client désactivé](2026-09-15-1320-deny-me-operations-to-disabled-customers.md) `9f28340` | Le statut existait, personne ne le lisait. |
| 15:18 | [Versionner les images des tests](2026-09-15-1518-version-the-images-used-by-api-tests.md) `eaaf496` | Un dépôt fraîchement cloné échouait. |
| 15:18 | [Vérifier le code sur GitLab](2026-09-15-1518-add-a-gitlab-ci-pipeline.md) `f8d52e4` | Analyse, style et tests, en parallèle. |
| 17:07 | [Tester toutes les images qu'on peut envoyer](2026-09-15-1707-test-every-product-image-upload-case.md) `a1b1d07` | Les tests révèlent que la limite de 10 Mo n'était jamais atteinte : PHP coupait à 2. |

### Mercredi 16 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 12:59 | [Un RabbitMQ pour le travail différé du service](2026-09-16-1259-add-an-internal-rabbitmq-broker-to-service-shop.md) `12fb6b8` | Le service reçoit sa propre file de messages, encore vide, et sa configuration est expliquée ligne par ligne. |
| 12:59 | [Accueillir le client Stripe](2026-09-16-1259-move-the-stripe-client-to-service-shop.md) `28f44b3` | Le paiement regarde la boutique. |

### Jeudi 24 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 19:30 | [Créer un client quand un compte naît](2026-09-24-1930-add-a-commutative-customer-provisioning-use-case.md) `e7207e7` | Un cas d'usage qu'on peut rejouer sans risque. |
| 19:30 | [Désactiver le client d'un compte supprimé](2026-09-24-1930-add-a-commutative-customer-disabling-use-case.md) `6d090ea` | Même quand le message arrive trop tôt. |

### Lundi 28 septembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 17:34 | [Se souvenir de ce qui a déjà été traité](2026-09-28-1734-add-an-inbox-for-already-processed-events.md) `a85bb27` | Une collection retient chaque événement traité, avec une date d'oubli. |
| 17:59 | [Dire où l'accès à la base a le droit de vivre](2026-09-28-1759-document-where-doctrine-access-may-live.md) `4deb44f` | Documentation seulement. |

## Octobre 2026

### Mardi 13 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 02:33 | [Noter « déjà fait » en même temps que l'effet](2026-10-13-0233-make-the-inbox-marking-join-the-callers-transaction.md) `93f3adb` | Si l'effet est annulé, la note l'est aussi. |
| 02:34 | [Expliquer l'inbox et la boîte d'envoi](2026-10-13-0234-document-the-inbox-and-the-outbox.md) `22dd9ce` | Deux nouvelles pages. |

### Mardi 20 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 00:27 | [Une seconde façon de noter « déjà fait »](2026-10-20-0027-add-a-flushing-variant-to-the-inbox.md) `38aa3b6` | Quand un autre a déjà enregistré l'effet, la note s'écrit toute seule, juste après. |
| 00:50 | [Ranger les événements selon leur origine](2026-10-20-0050-split-messenger-events-by-provenance.md) `6465897` | Des fichiers déplacés, aucun effet. |
| 01:38 | [Lire ce que l'autre service annonce](2026-10-20-0138-translate-the-identity-user-events-contract.md) `ab80034` | Un texte JSON est traduit à l'entrée ; au-delà, personne ne sait d'où il vient. |
| 02:28 | [Un compte créé donne enfin un client](2026-10-20-0228-consume-the-user-events-queue.md) `bf683eb` | Le worker écoute la file et transforme chaque annonce en commande. |

### Mercredi 21 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 08:25 | [Écrire ce que la boutique tolère d'Identity](2026-10-21-0825-document-what-this-service-tolerates-from-the-publisher.md) `c181192` | Et tester un point qui ne l'était pas. |

### Jeudi 22 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 06:49 | [Corriger cinq failles connues dans les dépendances](2026-10-22-0649-bump-the-dependencies-carrying-security-advisories.md) `45c28d4` | Seul le fichier de verrouillage change. |
| 07:43 | [Accepter une exception à la règle d'accès à la base](2026-10-22-0743-accept-the-nbproductcommand-doctrine-access-as-an-exception.md) `a7e2228` | Le dépôt se contredisait. |
| 08:31 | [Mettre à jour API Platform 4.4 et Symfony 7.4.21](2026-10-22-0831-update-dependencies-to-api-platform-4-4-and-symfony-7-4-21.md) `81ff638` | Dans les limites déjà permises. |
| 08:37 | [Mettre à jour la recette de FrameworkBundle](2026-10-22-0837-update-the-symfony-framework-bundle-recipe.md) `01f1254` | Un fichier de préchargement. |
| 08:38 | [Mettre à jour la recette de Monolog](2026-10-22-0838-update-the-symfony-monolog-bundle-recipe.md) `356a201` | Un commentaire. |
| 08:39 | [Installer la recette des extensions Doctrine](2026-10-22-0839-install-the-stof-doctrine-extensions-bundle-recipe.md) `3cb1617` | Sans laisser écraser la configuration. |
| 08:40 | [Installer la recette de Stripe](2026-10-22-0840-install-the-stripe-stripe-php-recipe.md) `4aab483` | En évitant d'écraser la vraie clé. |
| 09:13 | [Documenter l'installation des recettes](2026-10-22-0913-document-the-contrib-recipes-and-how-to-install-one.md) `9c72f91` | Documentation seulement. |
| 09:25 | [Repartir d'une image PHP à jour pour la CI](2026-10-22-0925-pull-the-php-base-image-when-building-the-ci-image.md) `d6bd0f6` | Elle vieillissait sans bruit. |

### Vendredi 23 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 03:33 | [Un bus éteint fait attendre, il ne tue plus](2026-10-23-0333-keep-the-user-events-consumer-alive-while-the-bus-is-down.md) `8e991bc` | Le worker patiente et reprend seul, au lieu d'être abandonné après vingt minutes. |

### Samedi 24 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 07:11 | [Un message illisible n'est plus perdu](2026-10-24-0711-keep-undecodable-integration-events-in-the-failure-transport.md) `1771aa2` | Il est gardé en entier dans la file d'échec, et relu une fois le code corrigé. |
| 07:11 | [Ne pas perdre un message qui échoue deux fois](2026-10-24-0711-keep-a-failed-replay-in-its-failure-transport.md) `6e28411` | Le second échec le supprimait. |
| 07:46 | [Noter ce qu'il reste à faire pour la purge du cache](2026-10-24-0746-plan-the-cache-purge-tolerance-when-a-dependency-is-down.md) `1b7d471` | Un chantier reporté. |
| 09:10 | [Repérer un bus qui se tait](2026-10-24-0910-unblock-the-user-events-consumer-after-a-silent-bus-cut.md) `6a0ca40` | Une connexion coupée en silence est détectée en 30 secondes, et la réception repart vraiment. |
| 09:38 | [Nommer Identity au lieu de l'ancien dossier `api/`](2026-10-24-0938-name-service-identity-instead-of-the-old-api.md) `84e692a` | Trois fichiers de commentaires. |
| 16:28 | [Expliquer pourquoi le programme redémarre au retour du bus](2026-10-24-1628-explain-why-the-consumer-pid-can-change-in-the-outage-recipe.md) `2925c5e` | La recette de test laissait croire à un défaut. |

### Lundi 26 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 07:03 | [Corriger les chemins du catalogue dans la documentation](2026-10-26-0703-fix-the-stale-catalog-resource-paths-in-the-documentation.md) `8bbdb9c` | Des liens morts depuis le déménagement. |
| 07:03 | [Corriger trois liens morts](2026-10-26-0703-fix-the-dead-doc-links-in-the-layer-agents-md.md) `3fbd988` | Il manquait un niveau de dossier. |
| 07:09 | [Corriger la durée du cache dans la documentation](2026-10-26-0709-fix-the-stale-browser-cache-duration-in-the-documentation.md) `ecc9cfc` | Elle annonçait six heures, c'est zéro. |
| 16:55 | [Déplacer la liste des tris permis](2026-10-26-1655-move-list-sort-fields-from-repository-ports-to-their-queries.md) `d08b8b9` | De l'interface de la base vers la requête. |
| 16:55 | [Vérifier automatiquement qui dépend de qui](2026-10-26-1655-enforce-the-clean-architecture-dependency-rule-with-phpat.md) `f17ec4c` | La règle d'architecture n'est plus seulement écrite. |
| 18:07 | [Renommer deux méthodes « set »](2026-10-26-1807-rename-the-two-public-setters-of-customer-and-cartline.md) `617bf0f` | Un nom qui dit l'action. |
| 18:07 | [Comparer deux statuts de client](2026-10-26-1807-add-equals-to-customerstatus.md) `d15bcd2` | Le seul objet-valeur sans `equals()`. |
| 18:07 | [Mettre la règle « pas de compte » dans le client](2026-10-26-1807-move-the-no-account-rule-into-customer-disable.md) `72813f0` | Elle vivait dans le mauvais fichier. |
| 18:07 | [Vérifier la forme des classes du métier](2026-10-26-1807-guard-the-tactical-shape-of-domain-classes.md) `ee40804` | Un quatrième garde-fou. |

### Mercredi 28 octobre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 11:50 | [Supprimer une interface que personne n'utilise](2026-10-28-1150-remove-the-unused-configinterface-port.md) `3c67c6a` | `ConfigInterface`. |
| 11:50 | [Citer la bonne classe dans le guide](2026-10-28-1150-name-the-me-security-trait-of-this-service.md) `098e457` | Une ligne. |
| 15:38 | [Écrire le premier audit d'architecture](2026-10-28-1538-add-the-first-dated-architecture-audit.md) `3c8f545` | Une photo datée, jamais réécrite. |

## Décembre 2026

### Mercredi 2 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 06:48 | [Supprimer un groupe de champs sans effet](2026-12-02-0648-remove-admingroup-and-the-roleset-constants.md) `879635d` | Et les constantes de rôles avec lui. |
| 06:48 | [N'accepter qu'une adresse d'API pour désigner un parent](2026-12-02-0648-drop-write-groups-from-the-shop-api-resources.md) `4865274` | Un objet passait aussi, ou plantait. |
| 06:48 | [Ranger la ligne de panier avec les objets de sortie](2026-12-02-0648-move-cartlineresource-to-dto-as-cartlineoutput.md) `c6a21e6` | Ce n'est pas une ressource de l'API. |
| 07:38 | [Lister les corrections en attente](2026-12-02-0738-add-a-backlog-of-pending-shop-fixes-and-decisions.md) `9960e3b` | Un nouveau fichier de suivi. |
| 07:49 | [Relier cette décision à la documentation d'API Platform](2026-12-02-0749-tie-the-no-output-dto-decision-to-api-platforms-dto-as-a.md) `2257ee6` | Documentation seulement. |

### Vendredi 11 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 03:35 | [Cent éléments par page, pas plus](2026-12-11-0335-cap-itemsperpage-at-100-to-bound-cache-tags.md) `ccff75a` | Le plafond n'est pas là pour l'affichage : il empêche une réponse trop grosse pour traverser les serveurs. |
| 03:35 | [Des serveurs réglés pour de gros en-têtes](2026-12-11-0335-size-nginx-and-varnish-for-cache-tags.md) `d0bfbf9` | Une page de 50 produits répondait 502 ; nginx et Varnish acceptent maintenant cent éléments avec de la marge. |
| 05:08 | [Répondre 400 à un corps mal formé](2026-12-11-0508-map-serializer-errors-to-400-instead-of-500.md) `8a624cd` | L'API répondait 500. |
| 05:33 | [Cacher les bases au reste du réseau](2026-12-11-0533-publish-dev-storage-ports-on-loopback-only.md) `6acb63f` | Leurs ports étaient ouverts à tous. |
| 05:58 | [Laisser le worker finir son message](2026-12-11-0558-let-workers-finish-their-message-when-stopped.md) `e67a4b6` | Un arrêt normal ne coupe plus un travail en cours, et un arrêt brutal se rattrape en cinq minutes au lieu d'une heure. |
| 06:32 | [Une base éteinte fait attendre l'outbox](2026-12-11-0632-wait-for-the-outbox-database-instead-of-dying.md) `ac7eb37` | Même remède que pour le bus : le worker patiente et reprend seul. |
| 06:33 | [Prévoir la même chose pour RabbitMQ](2026-12-11-0633-plan-waiting-for-rabbitmq-in-the-async-consumer.md) `3f00265` | Noté, pas encore fait. |
| 07:09 | [Noter la mesure de la panne de RabbitMQ](2026-12-11-0709-record-the-measured-async-consumer-outage.md) `20eecfe` | La supposition est confirmée. |
| 07:53 | [RabbitMQ éteint n'arrête plus le worker](2026-12-11-0753-keep-the-async-consumer-alive-through-a-broker-outage.md) `2d500a4` | La troisième et dernière dépendance reçoit le même remède. |

### Lundi 14 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 09:10 | [Les images de produits quittent le disque](2026-12-14-0910-store-product-images-in-a-per-service-s3-bucket.md) `97d00d9` | Elles vont dans un stockage partagé, que toutes les instances voient. |
| 09:10 | [Versionner les images de démonstration](2026-12-14-0910-version-assets-and-drop-the-disk-upload-leftovers-skip-ci.md) `7f67f69` | Un dépôt cloné avait un catalogue sans images. |
| 13:26 | [Renommer l'adresse publique des images](2026-12-14-1326-rename-the-image-public-url-parameter-to-public-url.md) `344f862` | `upload_url` devient `public_url`. |
| 13:27 | [Réparer les arguments de `make`](2026-12-14-1327-stop-declaring-make-variables-as-phony-targets-skip-ci.md) `bcc3299` | `make console c="debug:router"` échouait. |

### Mardi 15 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 15:23 | [Ranger les événements reçus par service émetteur](2026-12-15-1523-refactor-the-integration-events-into-an-identity-layout-skip.md) `5adc0cd` | Vingt-six fichiers déplacés, aucun effet. |
| 19:23 | [Remplacer une exception dépréciée](2026-12-15-1923-throw-symfonys-accessdeniedexception-from-the-me-trait.md) `a39bc0d` | En gardant le 401. |
| 19:56 | [Retirer deux méthodes inutiles de `FileInterface`](2026-12-15-1956-remove-the-unused-file-name-and-extension-from-fileinterface.md) `acbd185` | Le nom et l'extension donnés par le client. |
| 20:13 | [Refuser un commit qui laisse du code sans test](2026-12-15-2013-fail-a-commit-when-a-line-of-src-goes-untested.md) `1aeb3d2` | Ligne par ligne. |
| 20:29 | [Couvrir tout le Domain](2026-12-15-2029-cover-the-whole-domain-with-its-own-tests.md) `293aacd` | Treize fichiers quittent la liste. |
| 20:30 | [Retirer un cas impossible](2026-12-15-2030-drop-the-impossible-empty-page-from-the-address-list.md) `e076dfe` | « Zéro élément par page ». |
| 20:30 | [Couvrir toute la couche de l'API](2026-12-15-2030-cover-the-whole-presentation-layer.md) `555335f` | Il ne reste que l'infrastructure. |
| 20:42 | [Reconstruire le cache avant de mesurer](2026-12-15-2042-rebuild-the-test-cache-before-measuring-coverage.md) `93e6720` | Un vieux cache décrivait une autre branche. |

### Mercredi 16 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 14:20 | [Expliquer où vivent les interfaces des bus](2026-12-16-1420-document-why-the-cqrs-bus-interfaces-live-in-application.md) `38ec84a` | Documentation seulement. |
| 14:20 | [Corriger un chemin dans la documentation](2026-12-16-1420-fix-the-stale-cqrs-adapter-path-in-the-documentation.md) `e48315a` | Une ligne. |
| 16:04 | [Interdire au cas d'usage de fabriquer une adresse d'image](2026-12-16-1604-forbid-the-application-from-resolving-public-file-urls.md) `b2233af` | Elle entrerait dans le cache. |
| 16:06 | [Recevoir les réglages d'image déjà typés](2026-12-16-1606-inject-image-bounds-and-public-url-as-typed-parameters.md) `9af8d72` | Une faute se voit plus tôt. |
| 16:12 | [Sortir les limites d'image de l'environnement](2026-12-16-1612-fix-the-product-image-bounds-in-parameters-yaml-not-in-the.md) `60b26c1` | C'est une règle, pas un réglage. |
| 16:25 | [Retirer des variables que personne ne lit](2026-12-16-1625-remove-dead-mailer-parameters-and-unread-stripe-variables.md) `4da0a35` | L'e-mail et une partie de Stripe. |
| 16:25 | [Vérifier les variables d'environnement](2026-12-16-1625-check-which-variables-belong-in-the-environment.md) `d76926c` | Pour que `.env.dist` dise la vérité. |
| 16:38 | [Répondre 200 au remplacement d'une image](2026-12-16-1638-answer-200-not-201-when-an-image-upload-replaces-it.md) `6333b14` | 201 annonçait une création. |
| 17:06 | [Tester un envoi interrompu](2026-12-16-1706-test-that-a-failed-product-image-upload-is-refused-even-with.md) `6f452ed` | Un fichier incomplet peut avoir une taille. |
| 17:10 | [Vérifier que l'ancienne image est supprimée](2026-12-16-1710-test-that-a-product-image-upload-removes-the-previous-one.md) `decd0ed` | Personne ne l'aurait remarqué. |
| 17:23 | [Des limites d'envoi cohérentes, et une erreur lisible](2026-12-16-1723-size-the-upload-limits-on-the-largest-upload-and-answer-413.md) `d7ff249` | Un fichier trop gros reçoit une réponse JSON claire, pas une page HTML de nginx. |

### Jeudi 17 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 12:01 | [Un message à la fois, pour ne plus en perdre](2026-12-17-1201-receive-one-sqs-message-at-a-time-on-user-events.md) `8f7e6e2` | Une rafale de messages finissait à la poubelle sans qu'aucun code les ait vus. |
| 14:00 | [Mesurer la couverture avec PCOV](2026-12-17-1400-measure-coverage-with-pcov-instead-of-xdebug.md) `879f358` | Plus rapide que Xdebug. |
| 15:02 | [Vérifier, agir, noter : écrit une seule fois](2026-12-17-1502-add-once-to-the-inbox-and-use-it-in-the-bus-handlers.md) `a3f3ed9` | L'ordre qui évite de perdre un événement ne dépend plus de chaque réaction. |
| 18:16 | [Montrer d'abord où va chaque message](2026-12-17-1816-move-the-messenger-routing-above-the-transports.md) `f821ee5` | Un déplacement de lignes. |
| 18:16 | [Dire que le pseudo circule sur le bus](2026-12-17-1816-document-the-username-carried-by-the-user-events.md) `d803139` | La documentation affirmait le contraire. |
| 18:19 | [Mettre à jour l'état du bus dans la documentation](2026-12-17-1819-say-that-identity-now-publishes-the-user-events.md) `19156f1` | Il fonctionne depuis longtemps. |

### Samedi 19 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 10:34 | [Appeler « modules » les dossiers du métier](2026-12-19-1034-call-the-folders-of-src-domain-modules-not-bounded-contexts.md) `66ecff0` | Une question de vocabulaire. |
| 10:57 | [Ranger les adaptateurs par fonction](2026-12-19-1057-sort-adapter-by-function-as-in-service-community.md) `c5eef8d` | Comme dans community. |
| 10:57 | [Finir de remplacer « contexte » par « module »](2026-12-19-1057-say-module-not-context-for-a-folder-of-src-domain.md) `a0b045a` | Dix-sept fichiers de texte. |

### Lundi 21 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 11:24 | [Donner un client aux comptes de démonstration](2026-12-21-1124-mirror-identitys-dev-accounts-as-fixture-customers.md) `b1053a7` | Se connecter menait nulle part. |

### Mardi 22 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 11:19 | [Empêcher GrumPHP d'attendre une réponse](2026-12-22-1119-stop-grumphp-from-waiting-for-an-answer-on-a-fixable-failure.md) `c88a7b6` | Il se bloquait sans rien dire. |

### Jeudi 24 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 01:57 | [Renommer la pile en `en_develop_v3`](2026-12-24-0157-rename-the-stack-to-en-develop-v3.md) `90e0f61` | Le projet n'est plus seulement une boutique. |
| 15:22 | [Suivre le nouveau nom du groupe GitLab](2026-12-24-1522-point-the-ci-image-to-the-en-develop-v3-group.md) `ba7a774` | L'adresse de l'image de CI. |
| 21:37 | [Chercher un produit par son titre](2026-12-24-2137-search-the-products-and-shop-categories-by-title.md) `578cbe2` | L'administration envoyait une recherche ignorée. |

### Vendredi 25 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 19:07 | [Chercher dans tous les textes du catalogue](2026-12-25-1907-search-every-text-of-the-catalogue.md) `45f936e` | Pas seulement le titre. |
| 20:09 | [Donner des textes réalistes au catalogue](2026-12-25-2009-give-the-demo-catalogue-realistic-texts.md) `19d0d99` | Données de démonstration. |
| 20:26 | [Ignorer les fichiers de gstack](2026-12-25-2026-ignore-the-local-gstack-files.md) `8b852e0` | Une ligne de `.gitignore`. |
| 20:49 | [Retirer le code mort de l'infrastructure](2026-12-25-2049-remove-the-dead-code-of-the-infrastructure-layer.md) `9ff2716` | Trois restes. |
| 20:49 | [Couvrir toute l'infrastructure](2026-12-25-2049-cover-the-whole-infrastructure-layer.md) `09035c5` | La liste des exceptions est vide. |
| 20:57 | [Répondre les erreurs en français](2026-12-25-2057-translate-the-errors-into-the-request-language.md) `b56be44` | Le service ne parlait qu'anglais. |
| 20:57 | [Traduire les messages des formulaires](2026-12-25-2057-translate-the-constraint-messages-of-the-api-into-french.md) `d3125e2` | La suite du commit précédent. |

### Dimanche 27 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 15:19 | [Comparer les identifiants sans tenir compte des majuscules](2026-12-27-1519-compare-uuids-regardless-of-case.md) `ad53f4e` | Deux écritures, un seul identifiant. |
| 15:20 | [Compter les caractères d'une adresse, pas les octets](2026-12-27-1520-count-address-lengths-in-characters.md) `dad619e` | Un « é » comptait double. |
| 15:20 | [Refuser de charger des données incohérentes](2026-12-27-1520-refuse-to-load-an-inconsistent-customer-or-cart.md) `255df21` | Un client avec deux adresses par défaut, ou un panier avec deux fois le même produit, est signalé dès la lecture. |
| 15:20 | [Mettre la règle des boucles dans la catégorie](2026-12-27-1520-move-the-category-cycle-rule-into-the-aggregate.md) `94d8f9b` | Une catégorie ne va pas sous elle-même. |
| 15:42 | [Donner un nom à chaque règle métier](2026-12-27-1542-name-every-domain-rule-in-an-assert-method.md) `753dfbe` | Des méthodes `assertXxx()`. |
| 16:20 | [On ne modifie plus une adresse dans le dos du client](2026-12-27-1620-return-copies-of-the-addresses-and-cart-lines.md) `70c7740` | Les adresses et les lignes de panier rendues sont des copies. |
| 16:20 | [Refuser une devise qui n'a pas trois lettres](2026-12-27-1620-refuse-a-currency-that-is-not-a-three-letter-code.md) `b8db739` | Seule une devise vide était refusée. |
| 16:48 | [Nommer aussi les règles de `Money`](2026-12-27-1648-name-the-rules-of-value-objects-with-several-fields.md) `a68a3d0` | La même convention que `753dfbe`. |
| 17:02 | [Expliquer comment resserrer une limite](2026-12-27-1702-document-how-to-tighten-a-value-object-limit.md) `06a74a5` | Documentation seulement. |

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
| 15:16 | [Couvrir l'API du catalogue cas par cas](2026-12-30-1516-cover-the-catalog-api-case-by-case.md) `2a42804` | Tests seulement : réponses entières, filtres, refus, compteurs de produits. |
| 15:36 | [Protéger le catalogue des écritures simultanées](2026-12-30-1536-protect-the-catalog-from-simultaneous-writes.md) `1e68565` | Une écriture devancée par une autre est rejouée toute seule. |
| 15:39 | [Refuser un prix au-dessus d'un million d'euros](2026-12-30-1539-refuse-a-product-price-above-a-million-euros.md) `8bbb768` | Un prix démesuré était enregistré comme 0 euro. |
| 15:40 | [Ignorer les espaces autour des champs du catalogue](2026-12-30-1540-ignore-the-spaces-around-the-fields-of-the-catalog.md) `4b19fba` | Même règle que pour les adresses. |
| 15:41 | [Un seul message pour un champ vide du catalogue](2026-12-30-1541-answer-one-message-for-an-empty-field-of-the-catalog.md) `0eb6c7f` | Même règle que pour les adresses. |
| 15:48 | [Lire le filtre « parent » comme le filtre « catégorie »](2026-12-30-1548-read-the-parent-filter-like-the-category-filter.md) `7f0918e` | Deux filtres du même genre, lus de deux façons. |
| 15:49 | [Retirer le tri des produits par titre de catégorie](2026-12-30-1549-remove-the-product-sort-by-category-title.md) `5e980a4` | L'API le documentait, mais il n'a jamais rien fait. |
| 15:50 | [Chercher dans le catalogue quelle que soit l'écriture d'une lettre](2026-12-30-1550-search-the-catalog-whatever-the-way-a-letter-is-written.md) `38f038f` | « velo », « vélo » et « œ » / « oe » se trouvent entre eux. |
| 20:08 | [Couvrir l'API du panier cas par cas](2026-12-30-2008-cover-the-cart-api-case-by-case.md) `090a9a4` | Tests seulement : montants exacts, refus, un panier par personne. |
| 21:07 | [Effacer les adresses et le panier d'un compte supprimé](2026-12-30-2107-erase-the-addresses-and-the-cart-of-a-deleted-account.md) `b96a4bf` | Le nom, la rue et le téléphone restaient dans le shop pour toujours. |
| 21:10 | [Ne pas toucher au panier quand la quantité est la même](2026-12-30-2110-leave-the-cart-untouched-when-the-quantity-is-the-same.md) `38d895e` | Passer de 3 à 3 comptait comme un changement. |
| 21:12 | [Décrire les routes du panier par ce qu'elles font](2026-12-30-2112-describe-the-cart-routes-by-what-they-do-in-the-api.md) `c61228f` | La documentation disait « Creates a ShopCart resource » pour l'ajout d'un produit. |

### Jeudi 31 décembre 2026

| Heure | Commit | Ce qu'il change |
|---|---|---|
| 18:04 | [Prévoir une durée limite pour la purge Varnish](2026-12-31-1804-plan-circuit-breakers-for-the-calls-that-can-hang.md) | Si Varnish ne répond plus, l'écriture attendrait jusqu'à 300 s. |
