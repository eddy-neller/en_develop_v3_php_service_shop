# Accepter un champ de formulaire envoyé en tableau

> `ec6e0be` · *Accept a multipart field sent as an array*
> mardi 29 décembre 2026, 12:30 · 3 fichiers, +33 −1 · sur `main`

## En bref

Un formulaire `multipart/form-data` peut envoyer un champ sous la forme `titre[fr]=Bonjour`. PHP en fait
lui-même un tableau. Or le décodeur n'attendait que des textes (`static function (string $element)`) :
avec un tableau, PHP levait une `TypeError`, et l'API répondait **500**.

## Le changement : `src/Infrastructure/ApiPlatform/Encoder/MultipartDecoder.php`

```php
return array_map(static function (mixed $element): mixed {
    if (!is_string($element)) {
        return $element;      // PHP en a déjà fait un tableau : rien à décoder
    }
    // … décodage JSON du texte, comme avant
```

Le tableau passe tel quel, et c'est la validation habituelle qui répond.

## Les tests

| Test | Ce qu'il prouve |
|---|---|
| `testDecodeKeepsAFieldSentAsAnArray` | le tableau ressort identique, même si l'une de ses valeurs ressemble à du JSON |
| « Unknown field sent as an array » | l'envoi d'image répond 422 « imageFile should not be blank », plus 500 |

---

[← précédent](2026-12-28-2238-ignore-an-unreadable-text-in-the-list-filters.md) · [index](README.md) · [suivant →](2026-12-29-1231-explain-why-a-title-without-letter-or-digit-is-refused.md)
