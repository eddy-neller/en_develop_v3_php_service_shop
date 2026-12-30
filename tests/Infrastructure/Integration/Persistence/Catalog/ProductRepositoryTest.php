<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Integration\Persistence\Catalog;

use App\Domain\Catalog\Exception\ProductNotFoundException;
use App\Domain\Catalog\Model\Product;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Infrastructure\Persistence\Mongo\Catalog\ProductDocument;
use App\Tests\Infrastructure\Integration\Persistence\MongoPersistenceTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Verification du repository MongoDB.
 *
 * Le `countNbProductByCategory()` de l'ancien repository ORM n'existe plus : la seule
 * lecture qui compte des produits par categorie passe desormais par le filtre
 * `category` de `list()`. C'est donc lui qui est verifie ici, contre un vrai MongoDB —
 * un mock ne dirait rien du mapping ni de la normalisation du filtre.
 */
final class ProductRepositoryTest extends MongoPersistenceTestCase
{
    public function testFindWithCategoryByIdLoadsTheProductCategoryWithoutItsTreeState(): void
    {
        $root = $this->aCategory('Root');
        $guitares = $this->aCategory('Guitares', $root->getId());
        $product = $this->aProduct('Stratocaster', $guitares->getId());

        $this->transactional->transactional(function () use ($root, $guitares, $product): void {
            $this->categories->save($root);
            $this->categories->save($guitares);
            $this->categories->save($this->aCategory('Electric guitars', $guitares->getId()));

            $this->products->save($product);
        });

        $item = $this->products->findWithCategoryById($product->getId());

        self::assertNotNull($item);
        self::assertSame($product->getId()->toString(), $item['product']->getId()->toString());
        self::assertNotNull($item['category']);
        self::assertSame($guitares->getId()->toString(), $item['category']->getId()->toString());
        self::assertFalse($item['category']->hasChildren());
    }

    public function testCountNbProductByCategory(): void
    {
        $guitares = $this->aCategory('Guitares');
        $basses = $this->aCategory('Basses');

        $this->transactional->transactional(function () use ($guitares, $basses): void {
            $this->categories->save($guitares);
            $this->categories->save($basses);

            $this->products->save($this->aProduct('Stratocaster', $guitares->getId()));
            $this->products->save($this->aProduct('Telecaster', $guitares->getId()));
            $this->products->save($this->aProduct('Jazz Bass', $basses->getId()));
        });

        $res = $this->products->list(
            filters: ['category' => $guitares->getId()->toString()],
            orderBy: [],
            page: 1,
            itemsPerPage: 10,
        );

        self::assertSame(2, $res['totalItems']);
        self::assertCount(2, $res['items']);
    }

    /**
     * Deux images envoyees au meme instant : la seconde remplace la premiere, et rend son nom pour que
     * son fichier soit efface. Sans version, chacune remplacerait la meme ancienne image, et l'un des
     * deux nouveaux fichiers resterait stocke sans que rien ne l'efface.
     */
    public function testAnImageThatLosesTheRaceReplacesTheOther(): void
    {
        $id = $this->saveAProduct()->getId();

        [$previous, $attempts] = $this->raced(
            fn (): ?string => $this->replaceImage($id, 'mine.jpg'),
            fn () => $this->database()->selectCollection('product')->updateOne(
                ['_id' => $id->toString()],
                ['$inc' => ['version' => 1], '$set' => ['imageName' => 'other.jpg']],
            ),
        );

        self::assertSame(['other.jpg', 2], [$previous, $attempts]);
        self::assertSame(1, $this->database()->selectCollection('product')->countDocuments(['imageName' => 'mine.jpg', 'version' => 3]));
    }

    /**
     * Sans version, l'envoi repondrait 200 pour un produit qui n'existe plus, et son fichier resterait.
     */
    public function testAnImageOfAProductDeletedMeanwhileFindsNoProduct(): void
    {
        $id = $this->saveAProduct()->getId();

        $this->expectException(ProductNotFoundException::class);

        $this->raced(
            fn (): ?string => $this->replaceImage($id, 'mine.jpg'),
            fn () => $this->database()->selectCollection('product')->deleteOne(['_id' => $id->toString()]),
        );
    }

    /**
     * L'image arrivee pendant la suppression part avec le produit : la suppression relit son nom.
     */
    public function testADeletionSeesTheImageThatArrivesMeanwhile(): void
    {
        $id = $this->saveAProduct()->getId();

        [$image, $attempts] = $this->raced(
            function () use ($id): ?string {
                $product = $this->products->findById($id) ?? throw new ProductNotFoundException();
                $this->products->delete($product);

                return $product->getImageName();
            },
            fn () => $this->database()->selectCollection('product')->updateOne(
                ['_id' => $id->toString()],
                ['$inc' => ['version' => 1], '$set' => ['imageName' => 'other.jpg']],
            ),
        );

        self::assertSame(['other.jpg', 2], [$image, $attempts]);
        self::assertSame(0, $this->database()->selectCollection('product')->countDocuments([]));
    }

    /**
     * Les fixtures ecrivent sans transaction.
     */
    public function testAProductIsDeletedOutsideATransaction(): void
    {
        $id = $this->saveAProduct()->getId();
        $document = $this->documentManager->find(ProductDocument::class, $id->toString());
        self::assertInstanceOf(ProductDocument::class, $document);

        $this->documentManager->remove($document);
        $this->documentManager->flush();

        self::assertSame(0, $this->database()->selectCollection('product')->countDocuments([]));
    }

    public function testAProductSavedBeforeVersionsExistedCanStillBeChanged(): void
    {
        $product = $this->saveAProduct();
        $this->database()->selectCollection('product')->updateOne(['_id' => $product->getId()->toString()], ['$unset' => ['version' => '']]);

        foreach (['first.jpg', 'second.jpg'] as $image) {
            $this->documentManager->clear();
            $stored = $this->products->findById($product->getId());
            self::assertNotNull($stored);
            $stored->updateImage($image, new DateTimeImmutable('2025-02-01 10:00:00'));

            $this->transactional->transactional(fn () => $this->products->save($stored));
        }

        self::assertSame(1, $this->database()->selectCollection('product')->countDocuments(['imageName' => 'second.jpg', 'version' => 2]));
    }

    public function testAProductSavedBeforeVersionsExistedCanStillBeDeleted(): void
    {
        $product = $this->saveAProduct();
        $this->database()->selectCollection('product')->updateOne(['_id' => $product->getId()->toString()], ['$unset' => ['version' => '']]);
        $this->documentManager->clear();

        $this->transactional->transactional(fn () => $this->products->delete($product));

        self::assertSame(0, $this->database()->selectCollection('product')->countDocuments([]));
    }

    /**
     * Le client envoie une IRI, pas un UUID nu : le filtre doit compter la meme chose.
     */
    public function testTheCategoryFilterAcceptsAnIri(): void
    {
        $guitares = $this->aCategory('Guitares');

        $this->transactional->transactional(function () use ($guitares): void {
            $this->categories->save($guitares);
            $this->products->save($this->aProduct('Stratocaster', $guitares->getId()));
        });

        $res = $this->products->list(
            filters: ['category' => '/shop/categories/' . $guitares->getId()->toString()],
            orderBy: [],
            page: 1,
            itemsPerPage: 10,
        );

        self::assertSame(1, $res['totalItems']);
    }

    public function testListSearchesTheTitleTheSubtitleAndTheDescription(): void
    {
        $this->saveCases();

        self::assertSame(['Étui rigide'], $this->titlesOf(['q' => 'etui']));
        // Chaque produit a pour sous-titre « Sous-titre de … », et pour description « Description de … ».
        self::assertSame(['Housse rigide', 'Housse souple'], $this->titlesOf(['q' => 'sous-titre de housse']));
        self::assertSame(['Étui rigide'], $this->titlesOf(['q' => 'DESCRIPTION DE ETUI']));
        self::assertSame([], $this->titlesOf(['q' => 'transport']));
    }

    public function testTheSearchAddsUpWithTheTitleFilter(): void
    {
        $this->saveCases();

        self::assertSame(['Housse rigide'], $this->titlesOf(['title' => 'rigide', 'q' => 'housse']));
        self::assertSame([], $this->titlesOf(['title' => 'souple', 'q' => 'etui']));
    }

    /**
     * Un filtre de categorie illisible n'exclut rien : il est ignore, comme un filtre absent.
     */
    #[DataProvider('unreadableCategoryFilter')]
    public function testAnUnreadableCategoryFilterIsIgnored(mixed $filter): void
    {
        $this->saveCases();

        self::assertCount(3, $this->titlesOf(['category' => $filter]));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function unreadableCategoryFilter(): iterable
    {
        yield 'a blank text' => ['  '];
        yield 'not an identifier' => ['guitares'];
        yield 'an IRI without identifier' => ['/shop/categories'];
        yield 'a list' => [['guitares']];
    }

    /**
     * `category.title` reste declare dans l'API, mais la categorie vit dans une autre collection : ce
     * tri est ignore, et les suivants s'appliquent.
     */
    public function testListIgnoresASortItCannotApply(): void
    {
        $this->saveCases();

        self::assertSame(
            ['Housse souple', 'Housse rigide', 'Étui rigide'],
            $this->titlesOf([], ['category.title' => 'asc', 'title' => 'desc']),
        );
    }

    /**
     * L'API expose une categorie non nullable : un produit dont la categorie a disparu est ecarte de
     * la liste, au lieu de la faire tomber en entier.
     */
    public function testListLeavesOutAProductWhoseCategoryIsMissing(): void
    {
        $this->saveCases();
        $this->transactional->transactional(function (): void {
            $this->products->save($this->aProduct('Orphelin', $this->categories->nextIdentity()));
        });

        self::assertSame(['Étui rigide', 'Housse rigide', 'Housse souple'], $this->titlesOf([]));
    }

    /**
     * Deux suppressions simultanees : la seconde ne trouve plus rien, et ne doit pas echouer.
     */
    public function testDeleteIgnoresAProductAlreadyDeleted(): void
    {
        $product = $this->aProduct('Stratocaster', $this->categories->nextIdentity());
        $this->transactional->transactional(function () use ($product): void {
            $this->products->save($product);
        });

        for ($attempt = 0; $attempt < 2; ++$attempt) {
            $this->transactional->transactional(function () use ($product): void {
                $this->products->delete($product);
            });
        }

        self::assertNull($this->products->findById($product->getId()));
    }

    private function saveCases(): void
    {
        $cases = $this->aCategory('Transport');

        $this->transactional->transactional(function () use ($cases): void {
            $this->categories->save($cases);
            foreach (['Étui rigide', 'Housse rigide', 'Housse souple'] as $title) {
                $this->products->save($this->aProduct($title, $cases->getId()));
            }
        });
    }

    /**
     * @param array<string, mixed>  $filters
     * @param array<string, string> $orderBy
     *
     * @return list<string>
     */
    private function titlesOf(array $filters, array $orderBy = ['title' => 'ASC']): array
    {
        return array_map(
            static fn (array $item): string => $item['product']->getTitle()->toString(),
            $this->products->list($filters, $orderBy, 1, 10)['items'],
        );
    }

    public function testFindByIdsResolvesSeveralProductsInOneRead(): void
    {
        $guitares = $this->aCategory('Guitares');
        $strat = $this->aProduct('Stratocaster', $guitares->getId());
        $tele = $this->aProduct('Telecaster', $guitares->getId());

        $this->transactional->transactional(function () use ($guitares, $strat, $tele): void {
            $this->categories->save($guitares);
            $this->products->save($strat);
            $this->products->save($tele);
            $this->products->save($this->aProduct('Jazz Bass', $guitares->getId()));
        });

        $found = $this->products->findByIds([$strat->getId(), $tele->getId()]);

        $ids = array_map(static fn ($product): string => $product->getId()->toString(), $found);
        sort($ids);
        $expected = [$strat->getId()->toString(), $tele->getId()->toString()];
        sort($expected);

        self::assertSame($expected, $ids);
    }

    public function testFindByIdsReturnsNothingForAnEmptyList(): void
    {
        $guitares = $this->aCategory('Guitares');

        $this->transactional->transactional(function () use ($guitares): void {
            $this->categories->save($guitares);
            $this->products->save($this->aProduct('Stratocaster', $guitares->getId()));
        });

        self::assertSame([], $this->products->findByIds([]));
    }

    /**
     * Le contrat qui compte pour le panier : un identifiant introuvable est simplement absent
     * du resultat, sans exception ni trou d'index. C'est ce qui permet a une ligne de panier
     * dont le produit a ete supprime d'etre ignoree a l'affichage plutot que de faire tomber
     * toute la lecture.
     */
    public function testFindByIdsSkipsUnknownIdentifiers(): void
    {
        $guitares = $this->aCategory('Guitares');
        $strat = $this->aProduct('Stratocaster', $guitares->getId());
        $ghost = $this->products->nextIdentity();

        $this->transactional->transactional(function () use ($guitares, $strat): void {
            $this->categories->save($guitares);
            $this->products->save($strat);
        });

        $found = $this->products->findByIds([$strat->getId(), $ghost]);

        self::assertCount(1, $found);
        self::assertSame($strat->getId()->toString(), $found[0]->getId()->toString());
    }

    private function saveAProduct(): Product
    {
        $guitares = $this->aCategory('Guitares');
        $product = $this->aProduct('Stratocaster', $guitares->getId());

        $this->transactional->transactional(function () use ($guitares, $product): void {
            $this->categories->save($guitares);
            $this->products->save($product);
        });
        $this->documentManager->clear();

        return $product;
    }

    private function replaceImage(ProductId $id, string $image): ?string
    {
        $product = $this->products->findById($id) ?? throw new ProductNotFoundException();
        $previous = $product->getImageName();

        $product->updateImage($image, new DateTimeImmutable('2025-02-01 10:00:00'));
        $this->products->save($product);

        return $previous;
    }
}
