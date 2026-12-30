<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Integration\Persistence\Catalog;

use App\Domain\Catalog\Exception\CategoryNotEmptyException;
use App\Domain\Catalog\Exception\CategoryNotFoundException;
use App\Domain\Catalog\Model\Category;
use App\Domain\Catalog\ValueObject\CategoryId;
use App\Infrastructure\Persistence\Mongo\Catalog\CategoryDocument;
use App\Tests\Infrastructure\Integration\Persistence\MongoPersistenceTestCase;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;

final class CategoryRepositoryTest extends MongoPersistenceTestCase
{
    public function testGedmoMaterializedPathMaintainsPathAndLevelWhenACategoryMoves(): void
    {
        $root = $this->aCategory('Root');
        $child = $this->aCategory('Child', $root->getId());
        $grandchild = $this->aCategory('Grandchild', $child->getId());

        $this->transactional->transactional(function () use ($root, $child, $grandchild): void {
            $this->categories->save($root);
            $this->categories->save($child);
            $this->categories->save($grandchild);
        });

        $this->documentManager->clear();
        $storedRoot = $this->documentManager->find(CategoryDocument::class, $root->getId()->toString());
        $storedChild = $this->documentManager->find(CategoryDocument::class, $child->getId()->toString());
        $storedGrandchild = $this->documentManager->find(CategoryDocument::class, $grandchild->getId()->toString());

        self::assertInstanceOf(CategoryDocument::class, $storedRoot);
        self::assertInstanceOf(CategoryDocument::class, $storedChild);
        self::assertInstanceOf(CategoryDocument::class, $storedGrandchild);
        self::assertSame($storedRoot->id . '/', $storedRoot->path);
        self::assertSame($storedRoot->path . $storedChild->id . '/', $storedChild->path);
        self::assertSame($storedChild->path . $storedGrandchild->id . '/', $storedGrandchild->path);
        self::assertSame(1, $storedRoot->level);
        self::assertSame(2, $storedChild->level);
        self::assertSame(3, $storedGrandchild->level);

        $movedChild = $this->categories->findById($child->getId());
        self::assertNotNull($movedChild);
        $movedChild->moveTo(null, false, new DateTimeImmutable());
        $this->transactional->transactional(function () use ($movedChild): void {
            $this->categories->save($movedChild);
        });

        $this->documentManager->clear();
        $storedChild = $this->documentManager->find(CategoryDocument::class, $child->getId()->toString());
        $storedGrandchild = $this->documentManager->find(CategoryDocument::class, $grandchild->getId()->toString());

        self::assertInstanceOf(CategoryDocument::class, $storedChild);
        self::assertInstanceOf(CategoryDocument::class, $storedGrandchild);
        self::assertNull($storedChild->parent);
        self::assertSame($storedChild->id . '/', $storedChild->path);
        self::assertSame(1, $storedChild->level);
        self::assertSame($storedChild->path . $storedGrandchild->id . '/', $storedGrandchild->path);
        self::assertSame(2, $storedGrandchild->level);
    }

    public function testRootFilterAndDescendantCheckUseTheMaterializedPath(): void
    {
        $root = $this->aCategory('Root');
        $child = $this->aCategory('Child', $root->getId());
        $grandchild = $this->aCategory('Grandchild', $child->getId());
        $otherRoot = $this->aCategory('Other root');

        $this->transactional->transactional(function () use ($root, $child, $grandchild, $otherRoot): void {
            $this->categories->save($root);
            $this->categories->save($child);
            $this->categories->save($grandchild);
            $this->categories->save($otherRoot);
        });

        $roots = $this->categories->list(['root' => 'true'], ['title' => 'ASC'], 1, 10);

        self::assertSame(2, $roots['totalItems']);
        self::assertTrue($this->categories->isDescendantOf($grandchild->getId(), $root->getId()));
        self::assertFalse($this->categories->isDescendantOf($root->getId(), $grandchild->getId()));
        self::assertFalse($this->categories->isDescendantOf($root->getId(), $root->getId()));
    }

    public static function provideTitleSearch(): Generator
    {
        yield 'part of a title, whatever the case' => ['STRAP', ['Strap cuir']];
        yield 'accents may be left out' => ['etui', ['Étui rigide', 'Petit étui']];
        yield 'accents may be typed for a title without any' => ['strâp', ['Strap cuir']];
        yield 'spaces around the text are ignored' => ['  cuir ', ['Strap cuir']];
        yield 'a pattern character is an ordinary one' => ['.*', []];
        yield 'an unknown text excludes everything' => ['zzz', []];
        yield 'an empty text filters nothing' => [' ', ['Étui rigide', 'Petit étui', 'Strap cuir']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideTitleSearch')]
    public function testListSearchesTheTitle(string $search, array $expected): void
    {
        $this->transactional->transactional(function (): void {
            foreach (['Étui rigide', 'Petit étui', 'Strap cuir'] as $title) {
                $this->categories->save($this->aCategory($title));
            }
        });

        $result = $this->categories->list(['q' => $search], ['title' => 'ASC'], 1, 10);

        self::assertSame($expected, array_map(
            static fn (Category $category): string => $category->getTitle()->toString(),
            $result['items'],
        ));
        self::assertSame(count($expected), $result['totalItems']);
    }

    /**
     * Une meme lettre s'ecrit de plusieurs facons : l'accent est un caractere a part dans un texte copie
     * depuis un Mac, et « œ » s'ecrit souvent « oe ».
     */
    public function testListSearchesEveryWayToWriteALetter(): void
    {
        $this->transactional->transactional(function (): void {
            foreach (['Étui', "Ve\u{0301}lo", 'Cœur', 'Coexister', 'ÆGIR', 'Žabka', 'Zoe+'] as $title) {
                $this->categories->save($this->aCategory($title));
            }
        });

        $searches = [
            "e\u{0301}tui" => ['Étui'],
            'velo' => ["Ve\u{0301}lo"],
            'vélo' => ["Ve\u{0301}lo"],
            'coeur' => ['Cœur'],
            'CŒ' => ['Coexister', 'Cœur'],
            'coéx' => ['Coexister'],
            'aegir' => ['ÆGIR'],
            'æ' => ['ÆGIR'],
            'ž' => ['Žabka'],
            'oe+' => ['Zoe+'],
            'cour' => [],
        ];

        foreach ($searches as $search => $expected) {
            $found = array_map(
                static fn (Category $category): string => $category->getTitle()->toString(),
                $this->categories->list(['q' => (string) $search], ['title' => 'asc'], 1, 10)['items'],
            );
            sort($found);
            self::assertSame($expected, $found, (string) $search);
        }
    }

    public function testListSearchesTheDescriptionWithinTheOtherFilters(): void
    {
        $root = $this->aCategory('Bagages', description: 'Étuis et housses');
        $child = $this->aCategory('Sangles', $root->getId(), 'Pour les étuis');
        $this->transactional->transactional(function () use ($root, $child): void {
            $this->categories->save($root);
            $this->categories->save($child);
        });

        self::assertSame(2, $this->categories->list(['q' => 'ETUIS'], [], 1, 10)['totalItems']);
        self::assertSame(1, $this->categories->list(['q' => 'ETUIS', 'level' => '1'], [], 1, 10)['totalItems']);
    }

    public function testListFiltersTheDirectChildrenOfAParentAndIgnoresAnUnknownSortField(): void
    {
        $root = $this->aCategory('Root');
        $first = $this->aCategory('Amplis', $root->getId());
        $second = $this->aCategory('Basses', $root->getId());
        $this->transactional->transactional(function () use ($root, $first, $second): void {
            $this->categories->save($root);
            $this->categories->save($first);
            $this->categories->save($second);
            $this->categories->save($this->aCategory('Grandchild', $first->getId()));
        });

        $children = $this->categories->list(
            ['parent' => $root->getId()->toString()],
            ['path' => 'asc', 'title' => 'desc'],
            1,
            10,
        );

        self::assertSame(['Basses', 'Amplis'], array_map(
            static fn (Category $category): string => $category->getTitle()->toString(),
            $children['items'],
        ));
    }

    /**
     * Deux suppressions simultanees : la seconde ne trouve plus rien, et ne doit pas echouer.
     */
    public function testDeleteIgnoresACategoryAlreadyDeleted(): void
    {
        $category = $this->aCategory('Amplis');
        $this->transactional->transactional(function () use ($category): void {
            $this->categories->save($category);
        });

        for ($attempt = 0; $attempt < 2; ++$attempt) {
            $this->transactional->transactional(function () use ($category): void {
                $this->categories->delete($category);
            });
        }

        self::assertNull($this->categories->findById($category->getId()));
    }

    /**
     * Deux produits crees au meme instant comptent pour deux.
     */
    public function testTheProductCountKeepsTheOtherProduct(): void
    {
        $id = $this->saveACategory('Amplis')->getId();

        [$count, $attempts] = $this->raced(
            function () use ($id): int {
                $category = $this->categories->findById($id) ?? throw new CategoryNotFoundException();
                $category->increaseProductCount(new DateTimeImmutable());

                $this->categories->save($category);

                return $category->getProductCount();
            },
            fn () => $this->change($id, ['$inc' => ['version' => 1, 'nbProduct' => 1]]),
        );

        self::assertSame([2, 2], [$count, $attempts]);
        self::assertSame(1, $this->database()->selectCollection('category')->countDocuments(['nbProduct' => 2]));
    }

    /**
     * Le produit arrive entre la lecture d'une categorie vide et sa suppression : sans categorie, il
     * serait introuvable et impossible a supprimer.
     */
    public function testACategoryThatReceivesAProductMeanwhileIsNotDeleted(): void
    {
        $id = $this->saveACategory('Amplis')->getId();

        try {
            $this->raced(
                fn () => $this->deleteCategory($id),
                fn () => $this->change($id, ['$inc' => ['version' => 1, 'nbProduct' => 1]]),
            );
            self::fail('La categorie a ete supprimee avec son produit.');
        } catch (CategoryNotEmptyException) {
            self::assertSame(1, $this->database()->selectCollection('category')->countDocuments(['nbProduct' => 1]));
        }
    }

    /**
     * Gedmo Tree supprime de lui-meme les sous-categories de ce qu'il supprime : celle-ci ne doit pas
     * partir avec sa parente.
     */
    public function testACategoryThatReceivesAChildMeanwhileIsNotDeleted(): void
    {
        $parentId = $this->saveACategory('Amplis')->getId();
        $other = $this->saveACategory('Amplis a lampes');

        try {
            $this->raced(
                fn () => $this->deleteCategory($parentId),
                function () use ($parentId, $other): void {
                    $this->change($parentId, ['$inc' => ['version' => 1]]);
                    $this->change($other->getId(), ['$set' => [
                        'parent' => $parentId->toString(),
                        'path' => $parentId->toString() . '/' . $other->getId()->toString() . '/',
                        'level' => 2,
                    ]]);
                },
            );
            self::fail('La categorie a ete supprimee avec sa sous-categorie.');
        } catch (CategoryNotEmptyException) {
            self::assertSame(2, $this->database()->selectCollection('category')->countDocuments([]));
        }
    }

    /**
     * Celles d'avant le numero de version n'en ont pas.
     */
    public function testACategorySavedBeforeVersionsExistedCanStillBeChangedAndDeleted(): void
    {
        $id = $this->saveACategory('Amplis')->getId();
        $this->change($id, ['$unset' => ['version' => '']]);
        $this->documentManager->clear();

        $this->transactional->transactional(function () use ($id): void {
            $category = $this->categories->findById($id) ?? throw new CategoryNotFoundException();
            $category->describe(null, new DateTimeImmutable());

            $this->categories->save($category);
        });
        self::assertSame(1, $this->database()->selectCollection('category')->countDocuments(['version' => 1]));

        $this->change($id, ['$unset' => ['version' => '']]);
        $this->documentManager->clear();
        $this->transactional->transactional(fn () => $this->deleteCategory($id));

        self::assertSame(0, $this->database()->selectCollection('category')->countDocuments([]));
    }

    public function testFindTreeByIdBatchLoadsTheHasChildrenStateOfDirectChildren(): void
    {
        $root = $this->aCategory('Root');
        $category = $this->aCategory('Category', $root->getId());
        $leaf = $this->aCategory('Leaf', $category->getId());
        $branch = $this->aCategory('Branch', $category->getId());
        $this->transactional->transactional(function () use ($root, $category, $leaf, $branch): void {
            $this->categories->save($root);
            $this->categories->save($category);
            $this->categories->save($leaf);
            $this->categories->save($branch);
            $this->categories->save($this->aCategory('Grandchild', $branch->getId()));
        });

        $tree = $this->categories->findTreeById($category->getId());

        self::assertNotNull($tree);
        self::assertTrue($tree['category']->hasChildren());
        self::assertInstanceOf(Category::class, $tree['parent']);
        self::assertTrue($tree['parent']->hasChildren());
        self::assertNotNull($tree['children']);

        $children = [];
        foreach ($tree['children'] as $child) {
            $children[$child->getTitle()->toString()] = $child;
        }

        self::assertFalse($children['Leaf']->hasChildren());
        self::assertTrue($children['Branch']->hasChildren());
    }

    private function saveACategory(string $title): Category
    {
        $category = $this->aCategory($title);
        $this->transactional->transactional(fn () => $this->categories->save($category));
        $this->documentManager->clear();

        return $category;
    }

    private function deleteCategory(CategoryId $id): void
    {
        $category = $this->categories->findById($id) ?? throw new CategoryNotFoundException();
        $category->delete(new DateTimeImmutable());

        $this->categories->delete($category);
    }

    /**
     * Ecrit directement en base, comme un autre processus.
     *
     * @param array<string, mixed> $update
     */
    private function change(CategoryId $id, array $update): void
    {
        $this->database()->selectCollection('category')->updateOne(['_id' => $id->toString()], $update);
    }
}
