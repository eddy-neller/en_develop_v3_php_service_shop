<?php

declare(strict_types=1);

namespace App\Presentation\Ordering\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model;
use App\Presentation\Ordering\Dto\Cart\CartLineOutput;
use App\Presentation\Ordering\Dto\Cart\CartLinePatchInput;
use App\Presentation\Ordering\Dto\Cart\CartLinePostInput;
use App\Presentation\Ordering\State\Cart\CartDeleteProcessor;
use App\Presentation\Ordering\State\Cart\CartGetProvider;
use App\Presentation\Ordering\State\Cart\CartLineDeleteProcessor;
use App\Presentation\Ordering\State\Cart\CartLinePatchProcessor;
use App\Presentation\Ordering\State\Cart\CartLinePostProcessor;
use App\Presentation\RouteRequirements;
use ArrayObject;
use DateTimeImmutable;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    shortName: 'ShopCart',
    operations: [
        new Get(
            uriTemplate: '/cart',
            openapi: new Model\Operation(
                responses: [200 => new Model\Response('The cart')],
                summary: 'Shows the cart of the current customer.',
                description: 'The cart is empty, without `id` nor dates, until the first product is added. A product removed from the catalog is no longer shown.',
                security: [['JWT' => []]],
            ),
            name: self::PREFIX_NAME . 'get',
            provider: CartGetProvider::class,
        ),
        new Post(
            uriTemplate: '/cart/items',
            openapi: new Model\Operation(
                responses: [
                    201 => new Model\Response('The cart, with the product'),
                    404 => new Model\Response('Product or customer not found', new ArrayObject([
                        'application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Error']],
                    ])),
                ],
                summary: 'Adds a product to the cart.',
                description: 'A product already in the cart sees its quantity increased. A line holds 99 at most.',
                requestBody: new Model\RequestBody('The product to add', required: true),
                security: [['JWT' => []]],
            ),
            input: CartLinePostInput::class,
            name: self::PREFIX_NAME . 'item-post',
            processor: CartLinePostProcessor::class,
        ),
        new Patch(
            uriTemplate: '/cart/items/{productId}',
            uriVariables: ['productId' => new Link(fromClass: CartResource::class, identifiers: ['productId'], description: 'Product identifier')],
            requirements: ['productId' => RouteRequirements::UUID],
            openapi: new Model\Operation(
                responses: [200 => new Model\Response('The cart, with the new quantity')],
                summary: 'Changes the quantity of a product of the cart.',
                requestBody: new Model\RequestBody('The new quantity', required: true),
                security: [['JWT' => []]],
            ),
            input: CartLinePatchInput::class,
            read: false,
            name: self::PREFIX_NAME . 'item-patch',
            processor: CartLinePatchProcessor::class,
        ),
        new Delete(
            uriTemplate: '/cart/items/{productId}',
            uriVariables: ['productId' => new Link(fromClass: CartResource::class, identifiers: ['productId'], description: 'Product identifier')],
            requirements: ['productId' => RouteRequirements::UUID],
            status: 204,
            openapi: new Model\Operation(
                responses: [204 => new Model\Response('Product removed from the cart')],
                summary: 'Removes a product from the cart.',
                security: [['JWT' => []]],
            ),
            output: false,
            read: false,
            name: self::PREFIX_NAME . 'item-delete',
            processor: CartLineDeleteProcessor::class,
        ),
        new Delete(
            uriTemplate: '/cart',
            status: 204,
            openapi: new Model\Operation(
                responses: [204 => new Model\Response('Cart emptied')],
                summary: 'Empties the cart.',
                security: [['JWT' => []]],
            ),
            output: false,
            name: self::PREFIX_NAME . 'delete',
            processor: CartDeleteProcessor::class,
        ),
    ],
    routePrefix: '/shop/me',
    security: "is_granted('IS_AUTHENTICATED_FULLY')",
)]
final class CartResource
{
    private const string PREFIX_NAME = 'shop-cart-';

    #[Groups(['shop_cart:read'])]
    public ?string $id = null;

    /** @var CartLineOutput[] */
    #[Groups(['shop_cart:read'])]
    public array $items = [];

    #[Groups(['shop_cart:read'])]
    public int $totalQuantity = 0;

    #[Groups(['shop_cart:read'])]
    public float $subtotal = 0.0;

    #[Groups(['shop_cart:read'])]
    public string $currency = 'EUR';

    #[Groups(['shop_cart:read'])]
    public ?DateTimeImmutable $createdAt = null;

    #[Groups(['shop_cart:read'])]
    public ?DateTimeImmutable $updatedAt = null;
}
