# Décrire les réponses de l'API dans le schéma OpenAPI

> `ec278a0` · *Describe the API responses in the OpenAPI schema*
> lundi 28 décembre 2026, 18:27 · 12 fichiers, +502 −19 · sur `main`

## En bref

Le front React compare ses données de test à la réalité de l'API. Encore faut-il que le schéma OpenAPI
la décrive : jusqu'ici, il annonçait dans les listes des champs réservés au détail, et décrivait les
objets imbriqués comme « un tableau de n'importe quoi ». `GET /api/docs.jsonopenapi` donne maintenant un
schéma fidèle, **en dev et en test seulement**. Aucune réponse de l'API ne change.

```text
requête réelle    AutoGroup pose les groupes  ──> le serializer choisit les champs
schéma, avant     groupes inconnus            ──> tous les champs, partout
schéma, après     AutoGroupSchemaFactory      ──> <Ressource>-item  et  <Ressource>-col
                  PhpDocPropertyMetadataFactory ─> types précis, champs toujours envoyés = required
```

## Fichier par fichier

### `src/Infrastructure/ApiPlatform/JsonSchema/AutoGroupSchemaFactory.php` *(nouveau)*

`AutoGroup` choisit les groupes de sérialisation au moment de la requête : le générateur de schéma, qui
n'a pas de requête, ne les voyait pas. Ce décorateur les lui donne. Il produit deux schémas par
ressource, un pour le détail (`-item`), un pour la liste (`-col`).

Le détail qui compte : une ressource imbriquée dans une autre garde les groupes **de son parent**, donc
le nom de schéma du parent aussi. Sans cela, elle serait décrite comme son propre détail.

### `src/Infrastructure/ApiPlatform/JsonSchema/PhpDocPropertyMetadataFactory.php` *(nouveau)*

Il lit le `@var` d'une propriété `array` (`list<…>`, `array{champ: type}`), le seul endroit où sa forme
est écrite. Il marque aussi `required` ce qui est toujours envoyé : une propriété à `null`, ou réservée
par `security`, est absente de la réponse, donc jamais obligatoire.

Il n'agit que pendant la génération du schéma (option `schema_type`). Lire ces PHPDoc à l'exécution
changerait aussi la façon dont API Platform lit les corps de requête.

### `src/Infrastructure/ApiPlatform/Serializer/ContextBuilder/AutoGroup.php`

La méthode privée `getDefaultGroups()` devient `groupsOf()`, publique et statique : le schéma et les
vraies réponses partagent ainsi **la même** règle, sans copie.

### `config/packages/api_platform.yaml`

Le format `jsonopenapi` n'est déclaré que sous `when@dev` et `when@test`. Les deux décorateurs portent
`#[When]` pour la même raison.

### `src/Presentation/Catalog/ApiResource/CategoryResource.php`

Une seule ligne : `/** @var list<self>|null */` sur `$children`. Sans elle, les sous-catégories restaient
décrites comme « un tableau de n'importe quoi ».

### Les autres

| Fichier | Ce qui change |
|---|---|
| `docs/backlog.md` | l'entrée « l'OpenAPI des collections annonce des champs réservés à l'item » est retirée : c'est réglé. Celle sur `children` reste ouverte pour les étiquettes de cache |
| `src/Presentation/AGENTS.md` | la règle sur les `@var`, et pourquoi elle compte |
| `AGENTS.md`, `phpunit.dist.xml` | la suite `infra.api-platform.json_schema` |

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `OpenApiSchemaTest::testEveryResponseIsFullyDescribed` | aucun champ n'est « opaque » : un `array<string, mixed>` fait échouer la suite |
| `OpenApiSchemaTest::testListLeavesOutTheFieldsOfTheItem` | la liste n'annonce plus un champ du détail |
| `AutoGroupSchemaFactoryTest` | groupes et nom de schéma, ressource imbriquée, entrées laissées telles quelles |
| `PhpDocPropertyMetadataFactoryTest` | formes `array{…}`, listes, `required`, et rien hors génération du schéma |

## À retenir

Le `@var` d'une propriété `array` fait désormais partie du contrat : écrire `array<string, mixed>` fait
échouer `OpenApiSchemaTest`. La règle est dans `src/Presentation/AGENTS.md`.

---

[← précédent](2026-12-28-1759-name-the-right-openapi-security-scheme-in-the-docs.md) · [index](README.md) · [suivant →](2026-12-28-2236-answer-an-empty-list-for-a-page-beyond-any-integer.md)
