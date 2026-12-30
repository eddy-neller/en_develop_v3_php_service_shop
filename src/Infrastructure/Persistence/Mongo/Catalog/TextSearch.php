<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mongo\Catalog;

use MongoDB\BSON\Regex;
use Normalizer;

/**
 * Recherche d'un texte n'importe ou dans un champ, sans casse ni accents obligatoires : « etui »
 * trouve « Étui », et l'inverse.
 *
 * Une collation MongoDB saurait ignorer les accents, mais `$regex` ne la lit pas. Chaque lettre qui
 * peut porter un accent devient donc une classe de caracteres : `e` s'ecrit `[eèéêë]`.
 *
 * Un accent peut aussi etre un caractere a part, pose apres sa lettre : c'est ce que donne un texte
 * copie depuis un Mac. Il est admis dans le texte cherche comme dans le texte enregistre.
 */
final readonly class TextSearch
{
    private const array ACCENTED_LETTERS = [
        'a' => 'àáâãäå',
        'c' => 'ç',
        'e' => 'èéêë',
        'i' => 'ìíîï',
        'n' => 'ñ',
        'o' => 'òóôõö',
        'u' => 'ùúûü',
        'y' => 'ýÿ',
    ];

    /** « coeur » trouve « cœur », et l'inverse. */
    private const array LIGATURES = ['oe' => 'œ', 'ae' => 'æ'];

    private const string COMBINING_ACCENTS = '[\x{0300}-\x{036f}]*';

    /**
     * @return Regex|null `null` quand il n'y a rien a chercher, ou rien de lisible (`?q=%FF`)
     */
    public static function fromRaw(mixed $search): ?Regex
    {
        if (!is_string($search) || '' === trim($search) || !mb_check_encoding($search, 'UTF-8')) {
            return null;
        }

        // D'abord « e » suivi d'un accent en « é », puis « é » en « e ».
        $text = (string) Normalizer::normalize(mb_strtolower(trim($search)), Normalizer::FORM_C);
        $patterns = [];
        foreach (self::ACCENTED_LETTERS as $letter => $accented) {
            $text = str_replace(mb_str_split($accented), $letter, $text);
            $patterns[$letter] = '[' . $letter . $accented . ']' . self::COMBINING_ACCENTS;
        }

        foreach (self::LIGATURES as $letters => $ligature) {
            $text = str_replace($ligature, $letters, $text);
            $patterns[$letters] = '(?:' . $patterns[$letters[0]] . $patterns[$letters[1]] . '|' . $ligature . ')';
        }

        // Echapper d'abord : une saisie utilisateur ne doit jamais devenir un motif.
        return new Regex(strtr(preg_quote($text, '/'), $patterns), 'i');
    }
}
