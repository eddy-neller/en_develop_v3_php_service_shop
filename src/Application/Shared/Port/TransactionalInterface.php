<?php

declare(strict_types=1);

namespace App\Application\Shared\Port;

interface TransactionalInterface
{
    /**
     * Enregistre tout ce que l'operation modifie, ou rien.
     *
     * Elle est rejouee du debut quand une autre ecriture l'a devancee : elle lit donc elle-meme les
     * agregats qu'elle modifie. Lu avant l'appel, un agregat serait enregistre tel quel au second essai,
     * et ecraserait l'autre ecriture sans erreur.
     *
     * @template T
     *
     * @param callable():T $operation
     *
     * @return T
     */
    public function transactional(callable $operation);
}
