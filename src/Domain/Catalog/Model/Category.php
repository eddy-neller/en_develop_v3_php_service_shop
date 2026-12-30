<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Model;

use App\Domain\Catalog\Event\Category\CategoryCreatedEvent;
use App\Domain\Catalog\Event\Category\CategoryDeletedEvent;
use App\Domain\Catalog\Event\Category\CategoryDescriptionUpdatedEvent;
use App\Domain\Catalog\Event\Category\CategoryMovedEvent;
use App\Domain\Catalog\Event\Category\CategoryRenamedEvent;
use App\Domain\Catalog\Exception\CategoryCycleException;
use App\Domain\Catalog\Exception\CategoryNotEmptyException;
use App\Domain\Catalog\ValueObject\CategoryDescription;
use App\Domain\Catalog\ValueObject\CategoryId;
use App\Domain\Catalog\ValueObject\CategoryTitle;
use App\Domain\SharedKernel\Event\DomainEventTrait;
use App\Domain\SharedKernel\ValueObject\Slug;
use DateTimeImmutable;
use InvalidArgumentException;

final class Category
{
    use DomainEventTrait;

    private function __construct(
        private CategoryId $id,
        private CategoryTitle $title,
        private ?CategoryDescription $description,
        private Slug $slug,
        private ?CategoryId $parentId,
        private int $productCount,
        private int $level,
        private bool $hasChildren,
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {
    }

    public static function create(
        CategoryId $id,
        CategoryTitle $title,
        Slug $slug,
        DateTimeImmutable $now,
        ?CategoryId $parentId = null,
        ?CategoryDescription $description = null,
    ): self {
        $category = new self(
            id: $id,
            title: $title,
            description: $description,
            slug: $slug,
            parentId: $parentId,
            productCount: 0,
            level: 0,
            hasChildren: false,
            createdAt: $now,
            updatedAt: $now,
        );

        $category->recordEvent(new CategoryCreatedEvent($id, $now));

        return $category;
    }

    public static function reconstitute(
        CategoryId $id,
        CategoryTitle $title,
        Slug $slug,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt,
        ?CategoryId $parentId = null,
        ?CategoryDescription $description = null,
        int $productCount = 0,
        int $level = 0,
        bool $hasChildren = false,
    ): self {
        self::assertLevelNotNegative($level);
        self::assertProductCountNotNegative($productCount);

        return new self(
            id: $id,
            title: $title,
            description: $description,
            slug: $slug,
            parentId: $parentId,
            productCount: $productCount,
            level: $level,
            hasChildren: $hasChildren,
            createdAt: $createdAt,
            updatedAt: $updatedAt,
        );
    }

    public function delete(DateTimeImmutable $now): void
    {
        $this->assertEmpty();

        $this->touch($now);

        $this->recordEvent(new CategoryDeletedEvent($this->id, $now));
    }

    public function rename(CategoryTitle $title, Slug $slug, DateTimeImmutable $now): void
    {
        $this->title = $title;
        $this->slug = $slug;
        $this->touch($now);

        $this->recordEvent(new CategoryRenamedEvent($this->id, $now));
    }

    public function describe(?CategoryDescription $description, DateTimeImmutable $now): void
    {
        $this->description = $description;
        $this->touch($now);

        $this->recordEvent(new CategoryDescriptionUpdatedEvent($this->id, $now));
    }

    /**
     * @param bool $parentIsDescendant lu dans l'arbre par le cas d'usage : l'agregat ne connait que
     *                                 son parent direct
     *
     * @throws CategoryCycleException
     */
    public function moveTo(?CategoryId $parentId, bool $parentIsDescendant, DateTimeImmutable $now): void
    {
        $this->assertNotItsOwnParent($parentId);
        $this->assertParentIsNotADescendant($parentIsDescendant);

        $this->parentId = $parentId;
        $this->touch($now);

        $this->recordEvent(new CategoryMovedEvent($this->id, $parentId, $now));
    }

    /**
     * Une sous-categorie arrive. La parente est modifiee elle aussi : c'est ce qui empeche de la
     * supprimer, ou de la deplacer sous cette meme sous-categorie, au meme instant.
     */
    public function receiveChild(DateTimeImmutable $now): void
    {
        $this->hasChildren = true;
        $this->touch($now);
    }

    public function increaseProductCount(DateTimeImmutable $now): void
    {
        ++$this->productCount;
        $this->touch($now);
    }

    public function decreaseProductCount(DateTimeImmutable $now): void
    {
        $this->assertHasProducts();

        --$this->productCount;
        $this->touch($now);
    }

    public function getId(): CategoryId
    {
        return $this->id;
    }

    public function getTitle(): CategoryTitle
    {
        return $this->title;
    }

    public function getDescription(): ?CategoryDescription
    {
        return $this->description;
    }

    public function getSlug(): Slug
    {
        return $this->slug;
    }

    public function getParentId(): ?CategoryId
    {
        return $this->parentId;
    }

    public function getProductCount(): int
    {
        return $this->productCount;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function hasChildren(): bool
    {
        return $this->hasChildren;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private static function assertLevelNotNegative(int $level): void
    {
        if ($level < 0) {
            throw new InvalidArgumentException('Category level must be positive.');
        }
    }

    private static function assertProductCountNotNegative(int $productCount): void
    {
        if ($productCount < 0) {
            throw new InvalidArgumentException('Product count cannot be negative.');
        }
    }

    private function assertHasProducts(): void
    {
        if (0 === $this->productCount) {
            throw new InvalidArgumentException('Product count cannot be negative.');
        }
    }

    private function assertEmpty(): void
    {
        if ($this->productCount > 0 || $this->hasChildren) {
            throw new CategoryNotEmptyException();
        }
    }

    private function assertNotItsOwnParent(?CategoryId $parentId): void
    {
        if (null !== $parentId && $this->id->equals($parentId)) {
            throw CategoryCycleException::parentIsItself();
        }
    }

    private function assertParentIsNotADescendant(bool $parentIsDescendant): void
    {
        if ($parentIsDescendant) {
            throw CategoryCycleException::parentIsDescendant();
        }
    }

    private function touch(DateTimeImmutable $now): void
    {
        $this->updatedAt = $now;
    }
}
