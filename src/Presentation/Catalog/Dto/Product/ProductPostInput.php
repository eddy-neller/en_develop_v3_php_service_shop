<?php

declare(strict_types=1);

namespace App\Presentation\Catalog\Dto\Product;

use App\Presentation\Catalog\ApiResource\CategoryResource;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

final class ProductPostInput
{
    #[Groups(['shop_product:write'])]
    #[Assert\Sequentially([
        new Assert\NotBlank(normalizer: 'trim'),
        new Assert\Length(
            min: 2,
            max: 100,
            normalizer: 'trim',
            minMessage: 'The title must be at least {{ limit }} characters long.',
            maxMessage: 'The title must be at most {{ limit }} characters long.'
        ),
    ])]
    public string $title;

    #[Groups(['shop_product:write'])]
    #[Assert\Sequentially([
        new Assert\NotBlank(normalizer: 'trim'),
        new Assert\Length(
            min: 2,
            max: 150,
            normalizer: 'trim',
            minMessage: 'The subtitle must be at least {{ limit }} characters long.',
            maxMessage: 'The subtitle must be at most {{ limit }} characters long.'
        ),
    ])]
    public string $subtitle;

    #[Groups(['shop_product:write'])]
    #[Assert\Sequentially([
        new Assert\NotBlank(normalizer: 'trim'),
        new Assert\Length(
            min: 2,
            max: 1000,
            normalizer: 'trim',
            minMessage: 'The description must be at least {{ limit }} characters long.',
            maxMessage: 'The description must be at most {{ limit }} characters long.'
        ),
    ])]
    public string $description;

    #[Groups(['shop_product:write'])]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(value: 1_000_000, message: 'The price must be at most {{ compared_value }} euros.')]
    public float $price;

    #[Groups(['shop_product:write'])]
    #[Assert\NotBlank]
    public CategoryResource $category;
}
