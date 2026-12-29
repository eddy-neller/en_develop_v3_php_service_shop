<?php

declare(strict_types=1);

namespace App\Presentation\Shared\State;

trait CollectionParameterNormalizerTrait
{
    private function normalizePaginationParameter(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * Dans l'ordre de la requête : le premier champ trie, les suivants départagent les ex aequo.
     *
     * @param list<string> $allowedFields
     *
     * @return array<string, 'ASC'|'DESC'>
     */
    private function normalizeOrderBy(mixed $requestedOrder, array $allowedFields): array
    {
        if (!is_array($requestedOrder)) {
            return [];
        }

        $orderBy = [];
        foreach ($requestedOrder as $field => $direction) {
            if (!in_array($field, $allowedFields, true) || !is_string($direction)) {
                continue;
            }

            $direction = strtoupper(trim($direction));
            if (!in_array($direction, ['ASC', 'DESC'], true)) {
                continue;
            }

            $orderBy[$field] = $direction;
        }

        return $orderBy;
    }
}
