<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Ordering;

use App\Domain\Customer\ValueObject\CustomerStatus;
use App\Infrastructure\Persistence\Mongo\Catalog\ProductDocument;
use App\Infrastructure\Persistence\Mongo\Ordering\CartDocument;
use App\Tests\Presentation\Api\BaseTest;
use App\Tests\Presentation\Api\Catalog\CatalogTestDataTrait;
use App\Tests\Presentation\Api\Customer\CustomerTestDataTrait;
use DateTimeImmutable;
use Generator;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le panier de la personne connectee : `/me/cart`.
 *
 * Chaque test part de deux produits, « Étui » a 19,99 € et « Sangle » a 0,10 €, et d'aucun panier.
 */
final class CartTest extends BaseTest
{
    use CatalogTestDataTrait;
    use CustomerTestDataTrait;

    private const string CART = self::URL_API . 'shop/me/cart';

    private const string ITEMS = self::CART . '/items';

    private const string UNKNOWN_ID = '550e8400-e29b-41d4-a716-446655440099';

    private const string OUT_OF_RANGE = 'quantity: This value should be between 1 and 99.';

    private const string MISFORMATTED = 'The input data is misformatted.';

    private string $case;

    private string $strap;

    protected function seedTestData(): void
    {
        $this->seedCatalogTestData();
        $this->seedCustomerTestData();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $categoryId = $this->giveCategory('Accessoires');
        $this->case = $this->giveProduct('Étui', $categoryId, price: 19.99);
        $this->strap = $this->giveProduct('Sangle', $categoryId, price: 0.1);
    }

    // ------------------------------------------------------------------ voir

    /**
     * Le panier n'est cree qu'au premier ajout : le lire ou le vider avant n'enregistre rien.
     */
    public function testThereIsNoCartUntilTheFirstAddition(): void
    {
        $empty = ['items' => [], 'totalQuantity' => 0, 'subtotal' => 0.0, 'currency' => 'EUR'];

        self::assertSame([Response::HTTP_OK, $empty], $this->send(Request::METHOD_GET, self::CART, null, 'user_member'));
        self::assertSame([Response::HTTP_NO_CONTENT, []], $this->send(Request::METHOD_DELETE, self::CART, null, 'user_member'));
        self::assertNull($this->storedCart());
    }

    public function testACartIsShownWithItsProducts(): void
    {
        $this->add($this->case, 2);
        $added = $this->add($this->strap, 3);

        $cart = $this->cart();

        self::assertSame($added, $cart);
        self::assertSame(['id', 'items', 'totalQuantity', 'subtotal', 'currency', 'createdAt', 'updatedAt'], array_keys($cart));
        self::assertSame([5, 40.28, 'EUR'], [$cart['totalQuantity'], $cart['subtotal'], $cart['currency']]);

        [$first, $second] = $cart['items'];
        self::assertNotSame($first['id'], $second['id']);
        self::assertSame([
            'id' => $first['id'],
            'productId' => $this->case,
            'productTitle' => 'Étui',
            'productSlug' => 'etui',
            'unitPrice' => 19.99,
            'quantity' => 2,
            'lineTotal' => 39.98,
        ], $first);
        // Trois fois 0,10 font 0,30, et non 0,30000000000000004.
        self::assertSame([$this->strap, 3, 0.3], [$second['productId'], $second['quantity'], $second['lineTotal']]);
    }

    /**
     * Le panier ne garde que l'identifiant du produit : le reste est relu dans le catalogue.
     */
    public function testTheCartFollowsTheCatalog(): void
    {
        $before = $this->add($this->case, 2);

        $this->changeProduct($this->case, ['title' => 'Housse', 'slug' => 'housse', 'priceAmount' => 1250, 'imageName' => 'housse.jpg']);

        $cart = $this->cart();
        $line = $cart['items'][0];
        self::assertSame(['Housse', 'housse', 12.5, 25.0], [$line['productTitle'], $line['productSlug'], $line['unitPrice'], $line['lineTotal']]);
        self::assertStringEndsWith('/housse.jpg', $line['imageUrl']);
        self::assertSame([25.0, $before['updatedAt']], [$cart['subtotal'], $cart['updatedAt']]);
    }

    /**
     * Le produit disparait du panier affiche, pas les autres. Sa ligne se retire encore : l'ecran de la
     * personne peut dater d'avant la suppression.
     */
    public function testAProductRemovedFromTheCatalogLeavesTheCart(): void
    {
        $this->add($this->case, 2);
        $this->add($this->strap, 3);
        self::assertSame(Response::HTTP_NO_CONTENT, $this->send(Request::METHOD_DELETE, self::URL_API . 'shop/products/' . $this->case, null, 'user_admin')[0]);

        self::assertSame([[$this->strap => 3], 3, 0.3], $this->summary($this->cart()));

        self::assertSame(Response::HTTP_NO_CONTENT, $this->remove($this->case));
        self::assertSame([$this->strap => 3], $this->storedLines());
    }

    // ------------------------------------------------------------------ ajouter

    public function testTheFirstAdditionCreatesTheCart(): void
    {
        [$code, $cart] = $this->send(Request::METHOD_POST, self::ITEMS, ['productId' => $this->case], 'user_member');

        // Un exemplaire quand la quantite n'est pas dite.
        self::assertSame([Response::HTTP_CREATED, [[$this->case => 1], 1, 19.99]], [$code, $this->summary($cart)]);
        self::assertSame($cart['id'], $this->storedCart()['_id'] ?? null);
        self::assertSame([$this->case => 1], $this->storedLines());
    }

    public function testTheSameProductAgainAddsToItsLine(): void
    {
        $first = $this->add($this->case, 2);
        $this->add($this->strap, 1);

        $cart = $this->add(strtoupper($this->case), 3);

        self::assertSame([[$this->case => 5, $this->strap => 1], 6, 100.05], $this->summary($cart));
        self::assertSame([$first['id'], $first['items'][0]['id']], [$cart['id'], $cart['items'][0]['id']]);
    }

    #[TestWith([99, 0])]
    #[TestWith([98, 1])]
    #[TestWith([1, 98])]
    public function testALineHoldsUpToNinetyNine(int $first, int $second): void
    {
        $this->add($this->case, $first);

        if (0 !== $second) {
            $this->add($this->case, $second);
        }

        self::assertSame([[$this->case => 99], 99, 1979.01], $this->summary($this->cart()));
        $this->refuses(Request::METHOD_POST, self::ITEMS, ['productId' => $this->case, 'quantity' => 1], Response::HTTP_UNPROCESSABLE_ENTITY, 'Cart line quantity must be between 1 and 99.');
        $this->refuses(Request::METHOD_POST, self::ITEMS, ['productId' => $this->case, 'quantity' => 1], Response::HTTP_UNPROCESSABLE_ENTITY, "La quantité d'une ligne du panier doit être comprise entre 1 et 99.", 'fr');
    }

    /**
     * Le plus cher des paniers d'un seul produit : ni arrondi, ni debordement.
     */
    public function testTheHighestPriceIsCounted(): void
    {
        $this->changeProduct($this->case, ['priceAmount' => 100_000_000]);

        self::assertSame([[$this->case => 99], 99, 99_000_000.0], $this->summary($this->add($this->case, 99)));
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('provideRefusedAdditions')]
    public function testARefusedAdditionLeavesTheCart(array $changes, int $code, string $detail, string $language = 'en'): void
    {
        $this->add($this->case, 2);

        $this->refuses(Request::METHOD_POST, self::ITEMS, $changes + ['productId' => $this->strap, 'quantity' => 1], $code, $detail, $language);
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: int, 2: string, 3?: string}>
     */
    public static function provideRefusedAdditions(): Generator
    {
        $invalid = Response::HTTP_UNPROCESSABLE_ENTITY;
        $notAnId = 'productId: This value is not a valid UUID.';

        yield 'Unknown product' => [['productId' => self::UNKNOWN_ID], Response::HTTP_NOT_FOUND, 'Product not found.'];
        yield 'Unknown product, in French' => [['productId' => self::UNKNOWN_ID], Response::HTTP_NOT_FOUND, 'Produit introuvable.', 'fr'];
        yield 'Product empty' => [['productId' => ''], $invalid, 'productId: This value should not be blank.'];
        yield 'Product null' => [['productId' => null], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Product is a number' => [['productId' => 12], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Product is not an identifier' => [['productId' => 'etui'], $invalid, $notAnId];
        yield 'Product is an IRI' => [['productId' => '/api/shop/products/' . self::UNKNOWN_ID], $invalid, $notAnId];
        yield 'Identifier of an unused version' => [['productId' => '01890a5d-ac96-774b-bcce-b302099a8057'], $invalid, $notAnId];

        yield from self::provideRefusedQuantities();
    }

    public function testAnAdditionNamesItsProduct(): void
    {
        $this->refuses(Request::METHOD_POST, self::ITEMS, [], Response::HTTP_UNPROCESSABLE_ENTITY, 'productId: This value should not be blank.');
        $this->refuses(Request::METHOD_POST, self::ITEMS, ['quantity' => 100], Response::HTTP_UNPROCESSABLE_ENTITY, "productId: This value should not be blank.\n" . self::OUT_OF_RANGE);
    }

    // ------------------------------------------------------------------ changer la quantite

    #[TestWith([1])]
    #[TestWith([99])]
    public function testAQuantityIsReplaced(int $quantity): void
    {
        $this->add($this->case, 2);
        $before = $this->add($this->strap, 3);

        [$code, $cart] = $this->changeQuantity($this->case, $quantity);

        self::assertSame([Response::HTTP_OK, $this->cart()], [$code, $cart]);
        self::assertSame([$this->case => $quantity, $this->strap => 3], $this->summary($cart)[0]);
        self::assertSame(array_column($before['items'], 'id'), array_column($cart['items'], 'id'));
        self::assertSame([$this->case => $quantity, $this->strap => 3], $this->storedLines());
    }

    /**
     * Un formulaire renvoye tel quel : le panier est rendu, sans nouvelle date ni ecriture.
     */
    public function testTheSameQuantityAgainChangesNothing(): void
    {
        $cart = $this->add($this->case, 3);
        $stored = $this->storedCart();

        self::assertSame([Response::HTTP_OK, $cart], $this->changeQuantity($this->case, 3));
        self::assertSame($stored, $this->storedCart());
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('provideRefusedQuantities')]
    public function testARefusedQuantityLeavesTheCart(array $payload, int $code, string $detail): void
    {
        $this->add($this->case, 2);

        $this->refuses(Request::METHOD_PATCH, self::ITEMS . '/' . $this->case, $payload, $code, $detail);
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedQuantities(): Generator
    {
        yield 'Zero' => [['quantity' => 0], Response::HTTP_UNPROCESSABLE_ENTITY, self::OUT_OF_RANGE];
        yield 'Negative' => [['quantity' => -1], Response::HTTP_UNPROCESSABLE_ENTITY, self::OUT_OF_RANGE];
        yield 'One hundred' => [['quantity' => 100], Response::HTTP_UNPROCESSABLE_ENTITY, self::OUT_OF_RANGE];
        yield 'Largest integer' => [['quantity' => PHP_INT_MAX], Response::HTTP_UNPROCESSABLE_ENTITY, self::OUT_OF_RANGE];
        yield 'Not a whole number' => [['quantity' => 1.5], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Quantity as a text' => [['quantity' => '2'], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Quantity null' => [['quantity' => null], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Quantity is a list' => [['quantity' => [1]], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
    }

    public function testAChangeNamesItsQuantity(): void
    {
        $this->add($this->case, 2);

        $this->refuses(Request::METHOD_PATCH, self::ITEMS . '/' . $this->case, [], Response::HTTP_UNPROCESSABLE_ENTITY, 'quantity: This value should not be null.');
    }

    // ------------------------------------------------------------------ retirer

    public function testAProductIsRemovedOnce(): void
    {
        $this->add($this->case, 2);
        $this->add($this->strap, 3);

        self::assertSame(Response::HTTP_NO_CONTENT, $this->remove(strtoupper($this->case)));
        self::assertSame([[$this->strap => 3], 3, 0.3], $this->summary($this->cart()));

        $this->refuses(Request::METHOD_DELETE, self::ITEMS . '/' . $this->case, null, Response::HTTP_NOT_FOUND, 'Cart line not found.');
        $this->refuses(Request::METHOD_DELETE, self::ITEMS . '/' . $this->case, null, Response::HTTP_NOT_FOUND, 'Ligne du panier introuvable.', 'fr');
    }

    /**
     * Le panier vide reste celui de la personne : le prochain ajout le reprend.
     */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testAnEmptiedCartIsUsedAgain(bool $atOnce): void
    {
        $id = $this->add($this->case, 2)['id'];

        self::assertSame(Response::HTTP_NO_CONTENT, $atOnce ? $this->send(Request::METHOD_DELETE, self::CART, null, 'user_member')[0] : $this->remove($this->case));

        $emptied = $this->cart();
        self::assertSame([$id, [[], 0, 0.0]], [$emptied['id'], $this->summary($emptied)]);

        self::assertSame([$id, [[$this->strap => 1], 1, 0.1]], [$this->add($this->strap, 1)['id'], $this->summary($this->cart())]);
    }

    public function testAnEmptyCartIsEmptiedWithoutAChange(): void
    {
        $this->add($this->case, 2);
        $this->send(Request::METHOD_DELETE, self::CART, null, 'user_member');
        $emptied = $this->storedCart();

        self::assertSame(Response::HTTP_NO_CONTENT, $this->send(Request::METHOD_DELETE, self::CART, null, 'user_member')[0]);
        self::assertSame($emptied, $this->storedCart());
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_POST, self::ITEMS, ['quantity' => 1]])]
    #[TestWith([Request::METHOD_PATCH, self::ITEMS . '/{product}', ['quantity' => 3]])]
    #[TestWith([Request::METHOD_DELETE, self::ITEMS . '/{product}', null])]
    #[TestWith([Request::METHOD_DELETE, self::CART, null])]
    public function testAChangeIsDated(string $method, string $path, ?array $payload): void
    {
        $this->add($this->case, 2);
        $longAgo = new UTCDateTime(new DateTimeImmutable('2025-01-01 10:00:00'));
        $this->carts()->updateOne([], ['$set' => ['createdAt' => $longAgo, 'updatedAt' => $longAgo]]);

        $this->send($method, $this->withProduct($path), $this->withRealProduct($payload), 'user_member');

        $cart = $this->cart();
        self::assertSame('2025-01-01', substr((string) $cart['createdAt'], 0, 10));
        self::assertGreaterThan('2026', $cart['updatedAt']);
    }

    // ------------------------------------------------------------------ a qui, et sous quelle forme

    /**
     * L'administrateur a son panier, comme tout le monde, et ne voit pas celui des autres.
     */
    public function testEveryoneHasTheirOwnCart(): void
    {
        $mine = $this->add($this->case, 2);
        $others = $this->add($this->case, 5, 'user_admin');

        self::assertNotSame($mine['id'], $others['id']);
        $this->send(Request::METHOD_PATCH, self::ITEMS . '/' . $this->case, ['quantity' => 7], 'user_admin');
        self::assertSame([$this->case => 7], $this->summary($this->cart('user_admin'))[0]);
        $this->send(Request::METHOD_DELETE, self::CART, null, 'user_admin');

        self::assertSame($mine, $this->cart());
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperations')]
    public function testAVisitorHasNoCart(string $method, string $path, ?array $payload): void
    {
        self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, $this->withProduct($path), $this->withRealProduct($payload), null)[0]);
    }

    /**
     * Le compte existe dans identity, mais le shop n'a pas encore appris sa creation.
     *
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperations')]
    public function testAnAccountWithoutCustomerHasNoCart(string $method, string $path, ?array $payload): void
    {
        $this->customers()->deleteOne(['userAccountId' => $this->userIdOf('user_member_1')]);

        $this->fails($method, $this->withProduct($path), $this->withRealProduct($payload), 'user_member_1', Response::HTTP_NOT_FOUND, 'Customer not found.');
        self::assertSame([3, 0], [$this->customers()->countDocuments(), $this->carts()->countDocuments()]);
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperations')]
    public function testADisabledCustomerKeepsTheirCartWithoutUsingIt(string $method, string $path, ?array $payload): void
    {
        $this->add($this->case, 2);
        $this->change('user_member', ['status' => CustomerStatus::DISABLED]);

        $this->refuses($method, $this->withProduct($path), $this->withRealProduct($payload), Response::HTTP_FORBIDDEN, 'Customer is disabled.');
    }

    public function testADeletedAccountLeavesNoCart(): void
    {
        $this->add($this->case, 2);
        $this->add($this->strap, 5, 'user_admin');

        $this->deleteAccount('user_member');

        self::assertNull($this->storedCart());
        self::assertSame([$this->strap => 5], $this->summary($this->cart('user_admin'))[0]);
        $this->refuses(Request::METHOD_POST, self::ITEMS, ['productId' => $this->case], Response::HTTP_FORBIDDEN, 'Customer is disabled.');
    }

    /**
     * @return Generator<string, array{string, string, array<string, mixed>|null}>
     */
    public static function provideOperations(): Generator
    {
        yield 'See' => [Request::METHOD_GET, self::CART, null];
        yield 'Empty' => [Request::METHOD_DELETE, self::CART, null];
        yield 'Add' => [Request::METHOD_POST, self::ITEMS, ['quantity' => 1]];
        yield 'Change a quantity' => [Request::METHOD_PATCH, self::ITEMS . '/{product}', ['quantity' => 3]];
        yield 'Remove' => [Request::METHOD_DELETE, self::ITEMS . '/{product}', null];
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_PATCH, ['quantity' => 3]])]
    #[TestWith([Request::METHOD_DELETE, null])]
    public function testAProductOutOfTheCartIsNotFound(string $method, ?array $payload): void
    {
        // Sans panier du tout, puis avec le panier d'un autre produit.
        $this->fails($method, self::ITEMS . '/' . $this->case, $payload, 'user_member', Response::HTTP_NOT_FOUND, 'Cart line not found.');
        self::assertNull($this->storedCart());

        $this->add($this->strap, 1);
        $this->refuses($method, self::ITEMS . '/' . $this->case, $payload, Response::HTTP_NOT_FOUND, 'Cart line not found.');
        $this->refuses($method, self::ITEMS . '/' . self::UNKNOWN_ID, $payload, Response::HTTP_NOT_FOUND, 'Cart line not found.');
        self::assertSame(Response::HTTP_NOT_FOUND, $this->send($method, self::ITEMS . '/etui', $payload, 'user_member')[0]);
    }

    #[TestWith([Request::METHOD_POST, self::ITEMS, 'application/json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, self::ITEMS, 'application/json', '', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, self::ITEMS, 'application/json', 'null', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, self::ITEMS, 'text/plain', '{}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PATCH, self::ITEMS . '/{product}', 'application/merge-patch+json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_PATCH, self::ITEMS . '/{product}', 'application/json', '{"quantity":3}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PUT, self::ITEMS . '/{product}', 'application/json', '{"quantity":3}', Response::HTTP_METHOD_NOT_ALLOWED])]
    #[TestWith([Request::METHOD_POST, self::CART, 'application/json', '{}', Response::HTTP_METHOD_NOT_ALLOWED])]
    public function testARequestInTheWrongFormIsRefused(string $method, string $path, string $type, string $body, int $code): void
    {
        $this->add($this->case, 2);
        $before = $this->storedCart();

        $response = $this->request($method, $this->withProduct($path), [
            'auth_bearer' => $this->getToken('user_member'),
            'headers' => ['Content-Type' => $type],
            'body' => $body,
        ]);

        self::assertSame($code, $response?->getStatusCode());
        self::assertSame($before, $this->storedCart());
    }

    // ------------------------------------------------------------------ aides

    /**
     * @return array<string, mixed>
     */
    private function cart(string $as = 'user_member'): array
    {
        [$code, $cart] = $this->send(Request::METHOD_GET, self::CART, null, $as);
        self::assertSame(Response::HTTP_OK, $code);

        return $cart;
    }

    /**
     * @return array<string, mixed>
     */
    private function add(string $productId, int $quantity, string $as = 'user_member'): array
    {
        [$code, $cart] = $this->send(Request::METHOD_POST, self::ITEMS, ['productId' => $productId, 'quantity' => $quantity], $as);
        self::assertSame(Response::HTTP_CREATED, $code);

        return $cart;
    }

    /**
     * @return array{int, array<mixed>}
     */
    private function changeQuantity(string $productId, int $quantity): array
    {
        return $this->send(Request::METHOD_PATCH, self::ITEMS . '/' . $productId, ['quantity' => $quantity], 'user_member');
    }

    private function remove(string $productId): int
    {
        return $this->send(Request::METHOD_DELETE, self::ITEMS . '/' . $productId, null, 'user_member')[0];
    }

    /**
     * La requete est refusee, et le panier enregistre n'a pas bouge.
     *
     * @param array<string, mixed>|null $payload
     */
    private function refuses(string $method, string $path, ?array $payload, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->storedCart();

        $this->fails($method, $path, $payload, 'user_member', $code, $detail, $language);
        self::assertSame($before, $this->storedCart());
    }

    private function withProduct(string $path): string
    {
        return str_replace('{product}', $this->case, $path);
    }

    /**
     * Un ajout nomme un vrai produit : c'est bien la personne qui est refusee.
     *
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>|null
     */
    private function withRealProduct(?array $payload): ?array
    {
        return ['quantity' => 1] === $payload ? ['productId' => $this->case] + $payload : $payload;
    }

    /**
     * @param array<string, mixed> $cart
     *
     * @return array{array<string, int>, int, float} les quantites par produit, leur total, le montant
     */
    private function summary(array $cart): array
    {
        return [array_column($cart['items'], 'quantity', 'productId'), $cart['totalQuantity'], $cart['subtotal']];
    }

    /**
     * Le panier de `user_member` tel qu'il est en base, `null` s'il n'en a pas.
     *
     * @return array<string, mixed>|null
     */
    private function storedCart(): ?array
    {
        $cart = $this->carts()->findOne(['customerId' => $this->stored('user_member')['_id']]);

        return null === $cart ? null : json_decode(json_encode($cart, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    private function carts(): Collection
    {
        return $this->getManager()->getDocumentCollection(CartDocument::class);
    }

    /**
     * @return array<string, int>
     */
    private function storedLines(): array
    {
        return array_column($this->storedCart()['lines'] ?? [], 'quantity', 'productId');
    }

    /**
     * @param array<string, mixed> $values
     */
    private function changeProduct(string $productId, array $values): void
    {
        $this->getManager()->getDocumentCollection(ProductDocument::class)->updateOne(['_id' => $productId], ['$set' => $values]);
        $this->getManager()->clear();
    }
}
