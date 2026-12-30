<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Catalog;

use App\Application\Catalog\Port\CategoryRepositoryInterface;
use App\Application\Catalog\Port\ProductRepositoryInterface;
use App\Application\Shared\Port\SlugGeneratorInterface;
use App\Application\Shared\Port\TransactionalInterface;
use App\Domain\Catalog\Model\Category;
use App\Domain\Catalog\Model\Product;
use App\Domain\Catalog\ValueObject\CategoryDescription;
use App\Domain\Catalog\ValueObject\CategoryId;
use App\Domain\Catalog\ValueObject\CategoryTitle;
use App\Domain\Catalog\ValueObject\ProductDescription;
use App\Domain\Catalog\ValueObject\ProductSubtitle;
use App\Domain\Catalog\ValueObject\ProductTitle;
use App\Domain\SharedKernel\ValueObject\Money;
use App\Infrastructure\Persistence\Mongo\Catalog\CategoryDocument;
use App\Infrastructure\Persistence\Mongo\Catalog\ProductDocument;
use DateTimeImmutable;
use RuntimeException;

trait CatalogTestDataTrait
{
    protected function seedCatalogTestData(): void
    {
        [$categories, $products, $transactional] = $this->catalogServices();

        (new CategoryTestDataSeeder($categories, $transactional))->seed();
        (new ProductTestDataSeeder($categories, $products, $transactional))->seed();
        $this->getManager()->clear();
    }

    /**
     * Une categorie creee un jour choisi, ce que l'API ne permet pas.
     *
     * @return string son identifiant
     */
    protected function giveCategory(string $title, int $day = 1, ?string $parentId = null, ?string $description = null): string
    {
        [$categories, , $transactional, $slugs] = $this->catalogServices();

        $category = Category::create(
            id: $categories->nextIdentity(),
            title: CategoryTitle::fromString($title),
            slug: $slugs->generate($title),
            now: new DateTimeImmutable(self::dayOf($day)),
            parentId: null === $parentId ? null : CategoryId::fromString($parentId),
            description: CategoryDescription::fromNullableString($description),
        );
        $transactional->transactional(static fn () => $categories->save($category));
        $this->getManager()->clear();

        return $category->getId()->toString();
    }

    /**
     * Un produit cree un jour choisi, compte par sa categorie.
     *
     * @return string son identifiant
     */
    protected function giveProduct(
        string $title,
        string $categoryId,
        int $day = 1,
        float $price = 19.99,
        string $subtitle = 'Un sous-titre',
        string $description = 'Une description',
    ): string {
        [$categories, $products, $transactional, $slugs] = $this->catalogServices();
        $now = new DateTimeImmutable(self::dayOf($day));

        $product = Product::create(
            id: $products->nextIdentity(),
            title: ProductTitle::fromString($title),
            subtitle: ProductSubtitle::fromString($subtitle),
            description: ProductDescription::fromString($description),
            price: Money::fromEuros($price),
            slug: $slugs->generate($title),
            categoryId: CategoryId::fromString($categoryId),
            now: $now,
        );
        $transactional->transactional(static function () use ($categories, $products, $product, $now): void {
            $category = $categories->findById($product->getCategoryId()) ?? throw new RuntimeException('Category of the product not found.');
            $category->increaseProductCount($now);

            $categories->save($category);
            $products->save($product);
        });
        $this->getManager()->clear();

        return $product->getId()->toString();
    }

    /** La date que l'API affiche pour ce jour. */
    protected static function dayOf(int $day): string
    {
        return sprintf('2025-02-%02dT10:00:00+01:00', $day);
    }

    /**
     * Tout le catalogue tel qu'il est en base, pour verifier qu'une requete n'y a rien change.
     *
     * @return array<string, mixed>
     */
    protected function storedCatalog(): array
    {
        $catalog = [];

        foreach ([CategoryDocument::class, ProductDocument::class] as $class) {
            foreach ($this->getManager()->getDocumentCollection($class)->find([], ['sort' => ['_id' => 1]]) as $document) {
                $catalog[] = $document;
            }
        }

        return json_decode(json_encode($catalog, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{CategoryRepositoryInterface, ProductRepositoryInterface, TransactionalInterface, SlugGeneratorInterface}
     */
    private function catalogServices(): array
    {
        $container = static::getContainer();
        $services = [
            $container->get(CategoryRepositoryInterface::class),
            $container->get(ProductRepositoryInterface::class),
            $container->get(TransactionalInterface::class),
            $container->get(SlugGeneratorInterface::class),
        ];

        if (
            !$services[0] instanceof CategoryRepositoryInterface
            || !$services[1] instanceof ProductRepositoryInterface
            || !$services[2] instanceof TransactionalInterface
            || !$services[3] instanceof SlugGeneratorInterface
        ) {
            throw new RuntimeException('Catalog test data services not found.');
        }

        return $services;
    }
}
