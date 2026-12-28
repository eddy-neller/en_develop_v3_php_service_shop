# Travaux en attente

Correctifs et décisions repérés, pas encore faits. Chaque entrée dit ce qu'on observe, d'où ça vient
et par où commencer. **Retirer l'entrée dans le commit qui la règle.** Par ordre de priorité.

---

## 1. Les catégories enfants ne sont jamais purgées par Varnish

*Repéré le 2026-12-02.*

- **Symptôme.** `CategoryResource::$children` n'est pas traité comme une relation : ses éléments
  n'entrent pas dans `Cache-Tags`.
- **Cause.** Son type n'est écrit qu'en PHPDoc (`@var list<…>`). Pour le lire, Symfony PropertyInfo
  a besoin de `phpdocumentor/reflection-docblock` / `type-resolver`, absents : le docblock est ignoré. Le
  schéma OpenAPI, lui, le lit (`PhpDocPropertyMetadataFactory`), pendant sa seule génération.
- **Pourquoi ce n'est pas un simple `composer require`.** Le paquet fait lire **tous** les docblocks
  du service : types OpenAPI, contrôles de dénormalisation, relations détectées. C'est une décision
  pour tout le service, pas un correctif local.
- **Piste.** Comparer avant / après réponses, `Cache-Tags` et OpenAPI complet sur toutes les
  ressources. Alternative locale à évaluer : déclarer le type de `children` sans PHPDoc.
