<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Integration\Persistence;

use App\Domain\Catalog\Exception\CategoryTitleAlreadyUsedException;
use App\Domain\Catalog\Exception\ProductTitleAlreadyUsedException;
use App\Domain\Catalog\ValueObject\CategoryTitle;
use App\Domain\Customer\Exception\CustomerAlreadyExistsException;
use App\Domain\Customer\Model\Customer;
use App\Domain\Customer\ValueObject\UserAccountId;
use App\Domain\Ordering\Model\Cart;
use App\Domain\SharedKernel\Exception\ConcurrentModificationException;
use App\Domain\SharedKernel\Exception\ConflictInterface;
use DateTimeImmutable;
use Doctrine\ODM\MongoDB\LockException;
use Generator;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\ServerException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;

/**
 * Garde-fou de l'atomicite des ecritures.
 *
 * `MongoTransactional::transactional()` ne tient sa promesse que si MongoDB tourne en
 * replica set : un serveur standalone refuse les transactions multi-documents. Retirer
 * `replication.replSetName` de `docker/mongodb/mongod.conf` ne casserait le demarrage de
 * rien — le flush deviendrait simplement une suite d'ecritures independantes, et
 * l'atomicite disparaitrait sans un seul message d'erreur.
 *
 * C'est ce test qui s'en apercoit. Ses deux cas de rollback ecrivent **d'abord** un
 * document valide, **puis** un document qui viole un index unique : sans transaction, le
 * premier survivrait au rejet du second. L'ordre n'est pas cosmetique, il fait le test —
 * verifie en remplacant `flush(['withTransaction' => true])` par `flush()`, qui les fait
 * bien passer au rouge tous les deux.
 *
 * Le rollback teste ici est celui du flush. Les requetes manuelles d'un repository
 * (`updateMany` de `shiftDescendantLevels`, agregations) n'en font pas partie : l'ODM ne
 * rend transactionnelles que les operations d'un meme flush. Les categories creees ici
 * sont donc volontairement sans parent, pour qu'aucune propagation de niveau ne vienne
 * brouiller ce qui est verifie.
 */
final class MongoTransactionalTest extends MongoPersistenceTestCase
{
    private const string ACCOUNT = '0b0f4d2e-5d0c-4a52-9d6b-0d5e6d8b7a11';

    /**
     * Le cas nominal documente dans AGENTS.md : creer un produit et toucher sa categorie
     * dans un meme cas d'usage commite les deux agregats ensemble.
     */
    public function testTwoAggregatesOfTheSameUseCaseAreCommittedTogether(): void
    {
        $guitares = $this->aCategory('Guitares');

        $this->transactional->transactional(function () use ($guitares): void {
            $this->categories->save($guitares);
            $this->products->save($this->aProduct('Stratocaster', $guitares->getId()));
        });

        self::assertSame(1, $this->countIn('category', ['title' => 'Guitares']));
        self::assertSame(1, $this->countIn('product', ['title' => 'Stratocaster']));
    }

    /**
     * Le rollback dans une meme collection.
     *
     * `Basses` est valide et persistee en premier ; `Guitares` viole ensuite
     * `category_title_uniq`. Le flush echoue : `Basses` ne doit pas avoir survecu.
     */
    public function testAWriteRejectedByAUniqueIndexRollsBackTheWholeFlush(): void
    {
        $this->transactional->transactional(function (): void {
            $this->categories->save($this->aCategory('Guitares'));
        });

        $failed = $this->transactionalFailure(function (): void {
            $this->categories->save($this->aCategory('Basses'));
            $this->categories->save($this->aCategory('Guitares'));
        });

        self::assertInstanceOf(Throwable::class, $failed);
        self::assertSame(0, $this->countIn('category', ['title' => 'Basses']));
        self::assertSame(1, $this->countIn('category', ['title' => 'Guitares']));
    }

    /**
     * Le rollback a travers deux collections.
     *
     * MongoDB ecrit `category` et `product` en deux operations distinctes : sans
     * transaction, l'echec de la seconde laisserait la premiere en base.
     */
    public function testARollbackSpansSeveralCollections(): void
    {
        $basses = $this->aCategory('Basses');

        $this->transactional->transactional(function () use ($basses): void {
            $this->categories->save($basses);
            $this->products->save($this->aProduct('Jazz Bass', $basses->getId()));
        });

        $guitares = $this->aCategory('Guitares');

        $failed = $this->transactionalFailure(function () use ($guitares): void {
            $this->categories->save($guitares);
            $this->products->save($this->aProduct('Jazz Bass', $guitares->getId()));
        });

        self::assertInstanceOf(Throwable::class, $failed);
        self::assertSame(0, $this->countIn('category', ['title' => 'Guitares']));
        self::assertSame(1, $this->countIn('product', ['title' => 'Jazz Bass']));
    }

    /**
     * Une exception levee par le callback survient avant le flush : rien n'est ecrit, et
     * l'exception doit ressortir telle quelle plutot que d'etre avalee.
     */
    public function testAnExceptionRaisedByTheCallbackWritesNothingAndPropagates(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('regle metier violee');

        try {
            $this->transactional->transactional(function (): void {
                $this->categories->save($this->aCategory('Guitares'));

                throw new RuntimeException('regle metier violee');
            });
        } finally {
            self::assertSame(0, $this->countIn('category', ['title' => 'Guitares']));
        }
    }

    /**
     * L'echec ne doit pas laisser le document rejete dans l'identity map : le `clear()`
     * de `MongoTransactional` garantit qu'une lecture suivante repart de la base et ne
     * voit pas le fantome.
     */
    public function testAFailedTransactionLeavesNoGhostInTheIdentityMap(): void
    {
        $this->transactionalFailure(function (): void {
            $this->categories->save($this->aCategory('Guitares'));

            throw new RuntimeException('regle metier violee');
        });

        self::assertNull($this->categories->findByTitle(CategoryTitle::fromString('Guitares')));
    }

    /**
     * L'echec du verrou optimiste doit ressortir en conflit metier, pas en erreur serveur.
     *
     * MongoDB n'ayant pas de `SELECT … FOR UPDATE`, les agregats dont l'etat depend de leur
     * propre contenu (plafond d'adresses, fusion de lignes de panier) sont proteges par un
     * `#[MongoDB\Version]`. Le perdant d'une course voit alors l'ODM lever une
     * `LockException` : non traduite, elle sortirait en **500** et accuserait le serveur
     * d'un conflit ordinaire. L'operation est rejouee ; le client ne voit que celle qui echoue a
     * chaque essai.
     */
    public function testALockFailureIsRetriedThenSurfacesAsAConflict(): void
    {
        $attempts = 0;

        $failed = $this->transactionalFailure(function () use (&$attempts): void {
            ++$attempts;
            $this->categories->save($this->aCategory('Guitares'));

            throw LockException::lockFailed(null);
        });

        self::assertSame(12, $attempts);
        self::assertInstanceOf(ConcurrentModificationException::class, $failed);
        self::assertInstanceOf(ConflictInterface::class, $failed);
        self::assertInstanceOf(LockException::class, $failed->getPrevious());
        self::assertSame(0, $this->countIn('category', ['title' => 'Guitares']));
    }

    /**
     * Les cas d'usage verifient l'unicite avant d'ecrire, mais deux requetes simultanees passent
     * toutes les deux ce controle : l'index unique arrete la seconde, qui doit recevoir la meme
     * reponse que si elle etait arrivee plus tard.
     *
     * @param class-string<Throwable> $expected
     */
    #[DataProvider('provideDuplicates')]
    public function testAValueAlreadyTakenIsAConflict(string $collection, array $taken, string $expected): void
    {
        $guitares = $this->aCategory('Guitares');
        $customer = Customer::create($this->customers->nextIdentity(), new DateTimeImmutable(), UserAccountId::fromString(self::ACCOUNT));
        $this->database()->selectCollection($collection)->insertOne($taken);

        $failed = $this->transactionalFailure(function () use ($collection, $guitares, $customer): void {
            match ($collection) {
                'category' => $this->categories->save($guitares),
                'product' => $this->products->save($this->aProduct('Jazz Bass', $guitares->getId())),
                default => $this->customers->save($customer),
            };
        });

        self::assertInstanceOf($expected, $failed);
        self::assertInstanceOf(ConflictInterface::class, $failed);
        self::assertInstanceOf(ServerException::class, $failed->getPrevious());
        self::assertSame(1, $this->countIn($collection, []));
    }

    /**
     * @return Generator<string, array{string, array<string, string>, class-string<Throwable>}>
     */
    public static function provideDuplicates(): Generator
    {
        yield 'Category title' => ['category', ['_id' => 'x', 'title' => 'Guitares', 'slug' => 'x'], CategoryTitleAlreadyUsedException::class];
        yield 'Category slug' => ['category', ['_id' => 'x', 'title' => 'guitares', 'slug' => 'guitares'], CategoryTitleAlreadyUsedException::class];
        yield 'Product title' => ['product', ['_id' => 'x', 'title' => 'Jazz Bass', 'slug' => 'x'], ProductTitleAlreadyUsedException::class];
        yield 'Product slug' => ['product', ['_id' => 'x', 'title' => 'jazz bass', 'slug' => 'jazz-bass'], ProductTitleAlreadyUsedException::class];
        yield 'Account of a customer' => ['customer', ['_id' => 'x', 'userAccountId' => self::ACCOUNT], CustomerAlreadyExistsException::class];
    }

    /**
     * Deux premiers ajouts au panier : le second essai trouve le panier que l'autre vient de creer.
     */
    public function testASecondCartForTheSameCustomerBecomesTheFirst(): void
    {
        $customerId = $this->customers->nextIdentity();
        $otherId = $this->carts->nextIdentity();
        $now = new DateTimeImmutable();

        [$cart, $attempts] = $this->raced(
            function () use ($customerId, $now): Cart {
                $cart = $this->carts->findByOwner($customerId) ?? Cart::create($this->carts->nextIdentity(), $customerId, $now);
                $this->carts->save($cart);

                return $cart;
            },
            fn () => $this->database()->selectCollection('cart')->insertOne([
                '_id' => $otherId->toString(),
                'customerId' => $customerId->toString(),
                'lines' => [],
                'createdAt' => new UTCDateTime($now),
                'updatedAt' => new UTCDateTime($now),
                'version' => 1,
            ]),
        );

        self::assertSame([$otherId->toString(), 2], [$cart->getId()->toString(), $attempts]);
        self::assertSame(1, $this->countIn('cart', []));
    }

    /**
     * L'autre ecriture n'est pas encore validee : MongoDB ne sait pas si la valeur sera prise.
     */
    public function testAWriteThatMeetsAnotherOneInProgressIsAConflict(): void
    {
        $session = $this->documentManager->getClient()->startSession();
        $session->startTransaction();
        $this->database()->selectCollection('category')->insertOne(['_id' => 'x', 'title' => 'Guitares', 'slug' => 'guitares'], ['session' => $session]);

        $failed = $this->transactionalFailure(fn () => $this->categories->save($this->aCategory('Guitares')));
        $session->abortTransaction();

        self::assertInstanceOf(ConcurrentModificationException::class, $failed);
        self::assertSame(0, $this->countIn('category', []));
    }

    /**
     * Un index qu'aucune regle metier n'explique, ici la cle du document : c'est un bug, pas un conflit.
     */
    public function testAnUnexpectedDuplicateIsLeftUntouched(): void
    {
        $raw = null;

        try {
            $this->database()->selectCollection('category')->insertMany([['_id' => 'x', 'title' => 'A', 'slug' => 'a'], ['_id' => 'x', 'title' => 'B', 'slug' => 'b']]);
        } catch (ServerException $raw) {
        }

        self::assertInstanceOf(ServerException::class, $raw);
        self::assertSame($raw, $this->transactionalFailure(static fn () => throw $raw));
    }

    /**
     * Toute autre defaillance doit continuer de ressortir intacte.
     * Traduire trop large masquerait un vrai bug derriere un 409 rejouable.
     */
    public function testAnyOtherFailureIsLeftUntouched(): void
    {
        $attempts = 0;
        $failed = $this->transactionalFailure(function () use (&$attempts): void {
            ++$attempts;

            throw new RuntimeException('regle metier violee');
        });

        self::assertInstanceOf(RuntimeException::class, $failed);
        // Une seule fois : la rejouer donnerait la meme erreur.
        self::assertSame(['regle metier violee', 1], [$failed->getMessage(), $attempts]);
    }

    public function testTheCallbackResultIsReturned(): void
    {
        $guitares = $this->aCategory('Guitares');

        $id = $this->transactional->transactional(function () use ($guitares): string {
            $this->categories->save($guitares);

            return $guitares->getId()->toString();
        });

        self::assertSame($guitares->getId()->toString(), $id);
    }

    /**
     * Joue une operation censee echouer et rend l'exception, pour que l'appelant puisse
     * verifier l'etat de la base ensuite. Un `expectException()` couperait le test avant
     * ces assertions, qui sont precisement l'objet du garde-fou.
     */
    /**
     * Compte en interrogeant la collection brute.
     *
     * Passer par le `DocumentManager` ferait lire l'identity map : un document rejete par
     * le serveur pourrait y repondre present et rendre le test complaisant.
     *
     * @param array<string, mixed> $filter
     */
    private function countIn(string $collection, array $filter): int
    {
        return $this->database()->selectCollection($collection)->countDocuments($filter);
    }
}
