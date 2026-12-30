<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Mongo;

use App\Application\Shared\Port\TransactionalInterface;
use App\Domain\Catalog\Exception\CategoryTitleAlreadyUsedException;
use App\Domain\Catalog\Exception\ProductTitleAlreadyUsedException;
use App\Domain\Customer\Exception\CustomerAlreadyExistsException;
use App\Domain\SharedKernel\Exception\ConcurrentModificationException;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\LockException;
use MongoDB\Driver\Exception\ServerException;
use Throwable;

final readonly class MongoTransactional implements TransactionalInterface
{
    /** Codes d'erreur du serveur MongoDB. */
    private const int WRITE_CONFLICT = 112;

    private const int DUPLICATE_KEY = 11000;

    /** Nom d'un index unique => ce que son refus veut dire pour celui qui ecrivait. */
    private const array UNIQUE_INDEXES = [
        'category_title_uniq' => CategoryTitleAlreadyUsedException::class,
        'category_slug_uniq' => CategoryTitleAlreadyUsedException::class,
        'product_title_uniq' => ProductTitleAlreadyUsedException::class,
        'product_slug_uniq' => ProductTitleAlreadyUsedException::class,
        'customer_user_account_uniq' => CustomerAlreadyExistsException::class,
        // Deux premiers ajouts au panier en meme temps : rejoue, le second trouve le panier du premier.
        'cart_customer_uniq' => ConcurrentModificationException::class,
    ];

    /** Essais d'une operation que d'autres ecritures devancent, et attente entre deux essais. */
    private const int MAX_ATTEMPTS = 12;

    private const int MAX_WAIT_IN_MICROSECONDS = 30_000;

    public function __construct(
        private DocumentManager $documentManager,
    ) {
    }

    /**
     * Rejoue l'operation entiere quand une autre ecriture l'a devancee : rien n'a ete enregistre, et le
     * nouvel essai relit tout. Celui qui a clique n'a pas a le faire lui-meme, et l'admin supprime dix
     * produits d'une categorie en dix requetes simultanees, qui changent toutes le meme compteur.
     *
     * L'operation doit donc pouvoir etre appelee plusieurs fois : ce qu'elle modifie, elle le lit ou le
     * cree elle-meme.
     */
    public function transactional(callable $operation)
    {
        for ($attempt = 1;; ++$attempt) {
            try {
                return $this->attempt($operation);
            } catch (ConcurrentModificationException $exception) {
                if (self::MAX_ATTEMPTS === $attempt) {
                    throw $exception;
                }

                // Au hasard : les requetes qui se sont genees ne doivent pas repartir ensemble.
                usleep(random_int(0, self::MAX_WAIT_IN_MICROSECONDS));
            }
        }
    }

    /**
     * @template T
     *
     * @param callable():T $operation
     *
     * @return T
     */
    private function attempt(callable $operation)
    {
        try {
            $result = $operation();

            $this->documentManager->flush(['withTransaction' => true]);

            return $result;
        } catch (Throwable $exception) {
            $this->documentManager->clear();

            throw $this->translate($exception);
        }
    }

    /**
     * Traduit en exception de domaine le refus d'une ecriture qui a perdu une course, ou qui prend une
     * valeur deja prise.
     *
     * Les documents dont l'etat depend de leur propre contenu — le plafond d'adresses d'un
     * client, la fusion de lignes d'un panier, le nombre de produits d'une categorie — portent un `#[MongoDB\Version]`, faute de
     * `SELECT … FOR UPDATE` cote MongoDB. Quand le perdant d'une course est rejete, l'ODM
     * leve une `LockException` : sans cette traduction elle remonterait telle quelle et
     * ressortirait en **500**, alors que c'est un conflit ordinaire, rejoue ici puis, s'il
     * persiste, rendu au client en **409**.
     *
     * MongoDB refuse aussi de lui-meme : une transaction qui touche ce qu'une autre est en train
     * d'ecrire, ou une valeur qu'un index unique connait deja. Les cas d'usage verifient l'unicite
     * avant d'ecrire, mais deux requetes simultanees passent toutes les deux ce controle, et « Éclair »
     * et « eclair », deux titres differents, ont le meme slug.
     *
     * La traduction vit ici, et pas dans `api_platform.yaml`, pour que les noms Doctrine et MongoDB
     * restent a l'interieur de `Persistence/`.
     */
    private function translate(Throwable $exception): Throwable
    {
        if ($exception instanceof LockException) {
            return new ConcurrentModificationException(previous: $exception);
        }

        if (!$exception instanceof ServerException) {
            return $exception;
        }

        return match ($exception->getCode()) {
            self::WRITE_CONFLICT => new ConcurrentModificationException(previous: $exception),
            self::DUPLICATE_KEY => $this->duplicate($exception),
            default => $exception,
        };
    }

    /**
     * Un index absent de la liste n'est pas un conflit attendu : son refus ressort tel quel.
     */
    private function duplicate(ServerException $exception): Throwable
    {
        preg_match('/ index: (\w+) dup key/', $exception->getMessage(), $matches);
        $conflict = self::UNIQUE_INDEXES[$matches[1] ?? ''] ?? null;

        return null === $conflict ? $exception : new $conflict(previous: $exception);
    }
}
