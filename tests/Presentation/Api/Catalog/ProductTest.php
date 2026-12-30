<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Catalog;

use App\Tests\Infrastructure\Double\Storage\InMemoryProductImageStorage;
use App\Tests\Presentation\Api\BaseTest;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;

/**
 * Les produits du catalogue : lus par tous, tenus par un administrateur. Leur categorie compte ses
 * produits.
 */
final class ProductTest extends BaseTest
{
    use CatalogTestDataTrait;

    private const string PRODUCTS = self::URL_API . 'shop/products';

    private const string CATEGORIES = self::URL_API . 'shop/categories';

    private const string UNKNOWN_ID = '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f';

    private const string UNKNOWN = self::PRODUCTS . '/' . self::UNKNOWN_ID;

    private const string MISFORMATTED = 'The input data is misformatted.';

    /** @var array<string, string> titre => identifiant */
    private array $ids = [];

    /** Trois produits dans « Cuir », un dans « Laine » ; « Vide » n'en a pas. */
    protected function seedTestData(): void
    {
        InMemoryProductImageStorage::reset();

        $this->ids['Cuir'] = $this->giveCategory('Cuir');
        $this->ids['Laine'] = $this->giveCategory('Laine', parentId: $this->ids['Cuir']);
        $this->ids['Vide'] = $this->giveCategory('Vide');
        $this->ids['Étui'] = $this->giveProduct('Étui', $this->ids['Cuir'], 3, 10.5, 'Pour lunettes', 'Fermeture (100%) aimantée');
        $this->ids['tapis'] = $this->giveProduct('tapis', $this->ids['Laine'], 1, 99.99, 'Grand format');
        $this->ids['Anneau'] = $this->giveProduct('Anneau', $this->ids['Cuir'], 4, 5, 'Petit étui offert');
        $this->ids['Zone'] = $this->giveProduct('Zone', $this->ids['Cuir'], 2, 10.5);
    }

    // ------------------------------------------------------------------ liste

    public function testTheListShowsTheProductsWithoutTheirTexts(): void
    {
        $product = [
            'id' => $this->ids['Étui'],
            'title' => 'Étui',
            'price' => 10.5,
            'slug' => 'etui',
            'createdAt' => self::dayOf(3),
        ];
        $query = ['title' => 'étui'];

        self::assertSame([[$product], '1', '1'], $this->listed(self::PRODUCTS, $query, null));
        self::assertSame([[$product], '1', '1'], $this->listed(self::PRODUCTS, $query, 'user_member'));
        // La categorie n'est montree qu'a l'administrateur.
        $category = ['category' => ['id' => $this->ids['Cuir'], 'title' => 'Cuir']];
        self::assertSame([[array_slice($product, 0, 4) + $category + $product], '1', '1'], $this->listed(self::PRODUCTS, $query, 'user_admin'));
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $expected
     */
    #[DataProvider('provideLists')]
    public function testTheProductsAreListed(array $query, array $expected, string $total = '4', string $pages = '1'): void
    {
        self::assertSame([$expected, $total, $pages], $this->titles($query));
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: list<string>, 2?: string, 3?: string}>
     */
    public static function provideLists(): Generator
    {
        $newest = ['Anneau', 'Étui', 'Zone', 'tapis'];

        yield 'Newest first' => [[], $newest];
        yield 'First page' => [['itemsPerPage' => 3], ['Anneau', 'Étui', 'Zone'], '4', '2'];
        yield 'Second page' => [['itemsPerPage' => 3, 'page' => 2], ['tapis'], '4', '2'];
        yield 'Beyond the last page' => [['page' => 9], []];
        // Un entier de plus et `(page - 1) * taille` ne tiendrait plus dans un entier.
        yield 'Largest page a request can name' => [['page' => (string) PHP_INT_MAX], []];

        foreach (['0', '-1', 'abc', '1.5', ''] as $value) {
            yield sprintf('Page and size "%s"', $value) => [['page' => $value, 'itemsPerPage' => $value], $newest];
        }

        // Dans le titre, le sous-titre ou la description, sans casse ni accents.
        yield 'Search' => [['q' => ' ETUI '], ['Anneau', 'Étui'], '2'];
        yield 'Search in the description' => [['q' => 'aimantee'], ['Étui'], '1'];
        yield 'Search signs' => [['q' => '(100%)'], ['Étui'], '1'];
        yield 'Search that is not a pattern' => [['q' => '.*'], [], '0', '0'];
        yield 'Search and field' => [['q' => 'etui', 'subtitle' => 'lunettes'], ['Étui'], '1'];

        // Un seul champ, avec la meme tolerance.
        yield 'Title' => [['title' => ' ETUI '], ['Étui'], '1'];
        yield 'Subtitle' => [['subtitle' => 'ETUI'], ['Anneau'], '1'];
        yield 'Description' => [['description' => 'une desc'], ['Anneau', 'Zone', 'tapis'], '3'];
        yield 'Title that is not a pattern' => [['title' => '.*'], [], '0', '0'];
        yield 'Title and subtitle' => [['title' => 'a', 'subtitle' => 'grand'], ['tapis'], '1'];

        yield 'By title' => [['order' => ['title' => 'asc']], ['Anneau', 'Étui', 'tapis', 'Zone']];
        yield 'By title, backwards' => [['order' => ['title' => 'desc']], ['Zone', 'tapis', 'Étui', 'Anneau']];
        yield 'By price, then by title' => [['order' => ['price' => 'asc', 'title' => 'desc']], ['Anneau', 'Zone', 'Étui', 'tapis']];
        yield 'Most expensive first, then by title' => [['order' => ['price' => 'desc', 'title' => 'asc']], ['tapis', 'Étui', 'Zone', 'Anneau']];
        yield 'Oldest first' => [['order' => ['createdAt' => 'asc']], array_reverse($newest)];

        // Ce qui ne se lit pas est ignore : la liste revient entiere.
        yield 'Unreadable filters' => [['category' => 'abc', 'q' => "\xFF", 'title' => "\xFF"], $newest];
        yield 'Filters given as lists' => [['category' => ['$ne' => 'x'], 'q' => ['a'], 'title' => ['a'], 'subtitle' => ['a'], 'description' => ['a']], $newest];
        yield 'Unknown filter' => [['price' => '5'], $newest];
        yield 'Unknown sort' => [['order' => ['subtitle' => 'asc']], $newest];
        yield 'Sort by category' => [['order' => ['category.title' => 'asc']], $newest];
        yield 'Unknown direction' => [['order' => ['title' => 'up']], $newest];
        yield 'Sort without direction' => [['order' => 'title'], $newest];
    }

    /**
     * Ceux de la categorie elle-meme, pas ceux de ses sous-categories.
     */
    public function testTheProductsOfACategoryAreListed(): void
    {
        $expected = [['Anneau', 'Étui', 'Zone'], '3', '1'];

        self::assertSame($expected, $this->titles(['category' => $this->ids['Cuir']]));
        self::assertSame($expected, $this->titles(['category' => strtoupper($this->ids['Cuir'])]));
        self::assertSame($expected, $this->titles(['category' => self::CATEGORIES . '/' . $this->ids['Cuir']]));
        self::assertSame([['Étui'], '1', '1'], $this->titles(['category' => $this->ids['Cuir'], 'title' => 'étui']));
        self::assertSame([[], '0', '0'], $this->titles(['category' => $this->ids['Vide']]));
        self::assertSame([[], '0', '0'], $this->titles(['category' => self::UNKNOWN_ID]));
    }

    // ------------------------------------------------------------------ fiche

    public function testAProductIsShown(): void
    {
        $product = [
            'id' => $this->ids['Étui'],
            'title' => 'Étui',
            'subtitle' => 'Pour lunettes',
            'description' => 'Fermeture (100%) aimantée',
            'price' => 10.5,
            'slug' => 'etui',
            'createdAt' => self::dayOf(3),
            'updatedAt' => self::dayOf(3),
        ];

        self::assertSame([Response::HTTP_OK, $product], $this->send(Request::METHOD_GET, $this->path('Étui'), null, null));
        self::assertSame([Response::HTTP_OK, $product], $this->send(Request::METHOD_GET, self::PRODUCTS . '/' . strtoupper($this->ids['Étui']), null, 'user_member'));
        // La categorie n'est montree qu'a l'administrateur.
        self::assertSame(
            ['id' => $this->ids['Cuir'], 'title' => 'Cuir', 'nbProduct' => 3, 'level' => 1],
            $this->shown('Étui')['category'],
        );
    }

    #[DataProvider('provideOperationsOnAProduct')]
    public function testAnUnknownProductIsNotFound(string $method, string $suffix, ?array $payload): void
    {
        $this->fails($method, self::UNKNOWN . $suffix, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Product not found.');
        $this->fails($method, self::UNKNOWN . $suffix, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Produit introuvable.', 'fr');

        self::assertSame(Response::HTTP_NOT_FOUND, $this->send($method, self::PRODUCTS . '/abc' . $suffix, $payload, 'user_admin')[0]);
    }

    /**
     * @return Generator<string, array{string, string, array<string, mixed>|null}>
     */
    public static function provideOperationsOnAProduct(): Generator
    {
        yield 'See' => [Request::METHOD_GET, '', null];
        yield 'Change' => [Request::METHOD_PATCH, '', ['price' => 3]];
        yield 'Delete' => [Request::METHOD_DELETE, '', null];
    }

    // ------------------------------------------------------------------ creation

    public function testAProductIsCreated(): void
    {
        [$code, $product] = $this->create(['title' => ' Sac à dos ', 'subtitle' => ' Tout cuir ', 'description' => ' Deux poches ', 'price' => 149.9]);

        self::assertSame(Response::HTTP_CREATED, $code);
        self::assertGreaterThan(self::dayOf(28), $product['createdAt']);
        self::assertSame([
            'id' => $product['id'],
            'title' => 'Sac à dos',
            'subtitle' => 'Tout cuir',
            'description' => 'Deux poches',
            'price' => 149.9,
            'slug' => 'sac-a-dos',
            'category' => ['id' => $this->ids['Vide'], 'title' => 'Vide', 'nbProduct' => 1, 'level' => 1],
            'createdAt' => $product['createdAt'],
            'updatedAt' => $product['createdAt'],
        ], $product);
        self::assertSame([Response::HTTP_OK, $product], $this->send(Request::METHOD_GET, self::PRODUCTS . '/' . $product['id'], null, 'user_admin'));
        self::assertSame(['Cuir' => 3, 'Laine' => 1, 'Vide' => 1], $this->counts());
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideAcceptedProducts')]
    public function testAProductIsCreatedWith(array $payload, array $expected): void
    {
        [$code, $product] = $this->create($payload);

        self::assertSame(Response::HTTP_CREATED, $code, $product['detail'] ?? '');
        $read = $this->send(Request::METHOD_GET, self::PRODUCTS . '/' . $product['id'], null, null)[1];
        // `1.0` s'ecrit `1.0` en JSON : le prix reste un nombre a virgule.
        self::assertSame($expected, array_intersect_key($read, $expected));
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideAcceptedProducts(): Generator
    {
        yield 'Shortest texts' => [['title' => 'ab', 'subtitle' => 'ab', 'description' => 'ab'], ['title' => 'ab', 'subtitle' => 'ab', 'description' => 'ab']];
        // Deux octets par caractere : la borne compte des caracteres.
        yield 'Longest texts, with accents' => [
            ['title' => str_repeat('é', 100), 'subtitle' => str_repeat('é', 150), 'description' => str_repeat('é', 1000)],
            ['title' => str_repeat('é', 100), 'subtitle' => str_repeat('é', 150), 'description' => str_repeat('é', 1000)],
        ];

        // Les espaces autour ne sont pas enregistres : ils ne comptent pas.
        yield 'Longest texts, with spaces around' => [
            ['title' => ' ' . str_repeat('a', 100) . "\n", 'subtitle' => ' ' . str_repeat('a', 150) . "\n", 'description' => ' ' . str_repeat('a', 1000) . "\n"],
            ['title' => str_repeat('a', 100), 'subtitle' => str_repeat('a', 150), 'description' => str_repeat('a', 1000)],
        ];

        // Un prix est range en centimes, au plus proche.
        foreach (['Free' => [0, 0.0], 'Whole price' => [12, 12.0], 'Highest price' => [1_000_000, 1_000_000.0], 'Cents' => [0.29, 0.29], 'Rounded up' => [19.999, 20.0], 'Rounded down' => [19.994, 19.99]] as $case => [$price, $expected]) {
            yield $case => [['price' => $price], ['price' => $expected]];
        }

        // Tenu par le serveur ; l'image s'envoie a part.
        yield 'What the administrator does not choose' => [['slug' => 'autre', 'imageUrl' => '/a.jpg'], ['slug' => 'neuf']];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedCreations')]
    public function testARefusedCreationStoresNothing(array $payload, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->storedCatalog();

        $this->fails(Request::METHOD_POST, self::PRODUCTS, $payload + $this->payload(), 'user_admin', $code, $detail, $language);

        self::assertSame($before, $this->storedCatalog());
    }

    /**
     * Refusees a la creation comme a la modification.
     *
     * @return Generator<string, array{0: array<string, mixed>, 1: int, 2: string, 3?: string}>
     */
    public static function provideRefusedValues(): Generator
    {
        $invalid = Response::HTTP_UNPROCESSABLE_ENTITY;

        foreach (['title' => 100, 'subtitle' => 150, 'description' => 1000] as $field => $max) {
            yield sprintf('%s too short', ucfirst($field)) => [[$field => 'a'], $invalid, sprintf('%1$s: The %1$s must be at least 2 characters long.', $field)];
            yield sprintf('%s too short without its spaces', ucfirst($field)) => [[$field => ' a '], $invalid, sprintf('%1$s: The %1$s must be at least 2 characters long.', $field)];
            yield sprintf('%s too long', ucfirst($field)) => [[$field => str_repeat('é', $max + 1)], $invalid, sprintf('%1$s: The %1$s must be at most %2$d characters long.', $field, $max)];
            yield sprintf('%s is a number', ucfirst($field)) => [[$field => 12], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
            yield sprintf('%s is a list', ucfirst($field)) => [[$field => ['Neuf']], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        }

        yield 'Every mistake at once, in French' => [
            ['title' => 'a', 'subtitle' => 'a', 'description' => 'a', 'price' => -1],
            $invalid,
            "title: Le titre doit contenir au moins 2 caractères.\nsubtitle: Le sous-titre doit contenir au moins 2 caractères.\ndescription: La description doit contenir au moins 2 caractères.\nprice: Cette valeur doit être supérieure ou égale à zéro.",
            'fr',
        ];
        yield 'Title of signs' => [['title' => '???'], $invalid, 'The title must contain at least one letter or digit.'];
        yield 'Title of pictures, in French' => [['title' => '🎸🎸'], $invalid, 'Le titre doit contenir au moins une lettre ou un chiffre.', 'fr'];
        yield 'Title already used' => [['title' => ' Zone '], Response::HTTP_CONFLICT, 'Product title is already used.'];
        yield 'Title that gives the same address' => [['title' => 'ZÔNE !'], Response::HTTP_CONFLICT, 'Un produit porte déjà ce titre.', 'fr'];

        foreach ([-0.01, -10] as $price) {
            yield sprintf('Price %s', $price) => [['price' => $price], $invalid, 'price: This value should be either positive or zero.'];
        }

        foreach ([1_000_000.01, 1e17, 1e300] as $price) {
            yield sprintf('Price %s', $price) => [['price' => $price], $invalid, 'price: The price must be at most 1000000 euros.'];
        }

        yield 'Price too high, in French' => [['price' => 2_000_000], $invalid, 'price: Le prix ne peut pas dépasser 1000000 euros.', 'fr'];

        foreach (['a text' => '12.5', 'a boolean' => true, 'a list' => [12.5]] as $case => $price) {
            yield 'Price is ' . $case => [['price' => $price], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        }

        yield 'Unknown category' => [['category' => self::CATEGORIES . '/' . self::UNKNOWN_ID], Response::HTTP_NOT_FOUND, 'Category not found.'];
        yield 'Category without its path' => [['category' => self::UNKNOWN_ID], Response::HTTP_BAD_REQUEST, sprintf('Invalid IRI "%s".', self::UNKNOWN_ID)];
        yield 'Category is an object' => [['category' => ['title' => 'Cuir']], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedCreations(): Generator
    {
        foreach (['title', 'subtitle', 'description', 'price', 'category'] as $field) {
            yield ucfirst($field) . ' null' => [[$field => null], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        }

        foreach (['title', 'subtitle', 'description'] as $field) {
            foreach (['empty' => '', 'made of spaces' => '   '] as $case => $value) {
                yield ucfirst($field) . ' ' . $case => [[$field => $value], Response::HTTP_UNPROCESSABLE_ENTITY, $field . ': This value should not be blank.'];
            }
        }

        yield 'An identifier is not chosen' => [['id' => self::UNKNOWN_ID], Response::HTTP_BAD_REQUEST, 'Update is not allowed for this operation.'];
    }

    public function testAnEmptyCreationNamesEveryMissingField(): void
    {
        $this->fails(
            Request::METHOD_POST,
            self::PRODUCTS,
            [],
            'user_admin',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            implode("\n", array_map(static fn (string $field): string => $field . ': This value should not be blank.', ['title', 'subtitle', 'description', 'price', 'category'])),
        );
    }

    // ------------------------------------------------------------------ modification

    /**
     * Tout le reste est compare avant et apres : un champ oublie par la requete ne doit pas bouger, et un
     * champ envoye doit etre enregistre, pas seulement repondu.
     *
     * @param array<string, mixed> $patch
     * @param array<string, mixed> $expected ce qui change, hors la date de modification
     */
    #[DataProvider('provideUpdates')]
    public function testAnUpdateChangesOnlyWhatItSends(array $patch, array $expected): void
    {
        $before = $this->shown('Étui');

        [$code, $after] = $this->send(Request::METHOD_PATCH, $this->path('Étui'), $patch, 'user_admin');

        self::assertSame(Response::HTTP_OK, $code, $after['detail'] ?? '');
        self::assertGreaterThan($before['updatedAt'], $after['updatedAt']);
        self::assertSame(array_replace($before, $expected, ['updatedAt' => $after['updatedAt']]), $after);
        self::assertSame($after, $this->shown('Étui'));
        self::assertSame(['Cuir' => 3, 'Laine' => 1, 'Vide' => 0], $this->counts());
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideUpdates(): Generator
    {
        yield 'Title, and its address' => [['title' => ' Sac à dos '], ['title' => 'Sac à dos', 'slug' => 'sac-a-dos']];
        yield 'Same title in capitals' => [['title' => 'ÉTUI'], ['title' => 'ÉTUI']];
        yield 'Subtitle' => [['subtitle' => ' Neuf '], ['subtitle' => 'Neuf']];
        yield 'Description' => [['description' => ' Neuve '], ['description' => 'Neuve']];
        yield 'Price' => [['price' => 12.345], ['price' => 12.35]];
        yield 'Free' => [['price' => 0], ['price' => 0.0]];
        yield 'Several fields' => [['subtitle' => 'Neuf', 'price' => 3], ['subtitle' => 'Neuf', 'price' => 3.0]];
        // Le formulaire de l'admin renvoie tout le produit, meme ce qui n'a pas change.
        yield 'The same values' => [['title' => 'Étui', 'subtitle' => 'Pour lunettes', 'description' => 'Fermeture (100%) aimantée', 'price' => 10.5], []];
        yield 'What the administrator does not choose' => [['price' => 3, 'slug' => 'autre', 'imageUrl' => '/a.jpg', 'createdAt' => '2001-01-01T00:00:00+00:00'], ['price' => 3.0]];
    }

    #[TestWith([[]])]
    #[TestWith([['title' => null, 'subtitle' => null, 'description' => null, 'price' => null, 'category' => null]])]
    public function testAnUpdateThatAsksNothingChangesNothing(array $patch): void
    {
        $before = $this->storedCatalog();

        self::assertSame([Response::HTTP_OK, $this->shown('Étui')], $this->send(Request::METHOD_PATCH, $this->path('Étui'), $patch, 'user_admin'));
        self::assertSame($before, $this->storedCatalog());
    }

    public function testAProductChangesCategory(): void
    {
        [$code, $product] = $this->send(Request::METHOD_PATCH, $this->path('Étui'), ['category' => self::CATEGORIES . '/' . $this->ids['Vide']], 'user_admin');

        self::assertSame([Response::HTTP_OK, ['id' => $this->ids['Vide'], 'title' => 'Vide', 'nbProduct' => 1, 'level' => 1]], [$code, $product['category'] ?? null]);
        self::assertSame($product, $this->shown('Étui'));
        self::assertSame(['Cuir' => 2, 'Laine' => 1, 'Vide' => 1], $this->counts());
        self::assertSame([['Étui'], '1', '1'], $this->titles(['category' => $this->ids['Vide']]));

        // La meme categorie n'est pas un changement.
        $this->send(Request::METHOD_PATCH, $this->path('Étui'), ['category' => self::CATEGORIES . '/' . $this->ids['Vide']], 'user_admin');
        self::assertSame(['Cuir' => 2, 'Laine' => 1, 'Vide' => 1], $this->counts());
        self::assertSame($product, $this->shown('Étui'));
    }

    /**
     * @param array<string, mixed> $patch
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedUpdates')]
    public function testARefusedUpdateLeavesTheProduct(array $patch, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->storedCatalog();

        $this->fails(Request::METHOD_PATCH, $this->path('Étui'), $patch, 'user_admin', $code, $detail, $language);

        self::assertSame($before, $this->storedCatalog());
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedUpdates(): Generator
    {
        foreach (['title', 'subtitle', 'description'] as $field) {
            foreach (['empty' => '', 'made of spaces' => '   '] as $case => $value) {
                yield ucfirst($field) . ' ' . $case => [[$field => $value], Response::HTTP_UNPROCESSABLE_ENTITY, sprintf('%1$s: The %1$s must be at least 2 characters long.', $field)];
            }
        }

        yield 'A good change beside a wrong one' => [['price' => 3, 'title' => 'a'], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: The title must be at least 2 characters long.'];
        yield 'A good change beside a title already used' => [['price' => 3, 'title' => 'Zone'], Response::HTTP_CONFLICT, 'Product title is already used.'];
        yield 'Identifier of another product' => [
            ['id' => self::UNKNOWN_ID, 'price' => 3],
            Response::HTTP_BAD_REQUEST,
            'The iri "' . self::UNKNOWN . '" does not reference the correct resource.',
        ];
    }

    // ------------------------------------------------------------------ suppression

    public function testAProductIsDeletedOnce(): void
    {
        self::assertSame([Response::HTTP_NO_CONTENT, []], $this->send(Request::METHOD_DELETE, $this->path('Étui'), null, 'user_admin'));

        $this->fails(Request::METHOD_GET, $this->path('Étui'), null, null, Response::HTTP_NOT_FOUND, 'Product not found.');
        $this->fails(Request::METHOD_DELETE, $this->path('Étui'), null, 'user_admin', Response::HTTP_NOT_FOUND, 'Product not found.');
        self::assertSame([['Anneau', 'Zone', 'tapis'], '3', '1'], $this->titles([]));
        self::assertSame(['Cuir' => 2, 'Laine' => 1, 'Vide' => 0], $this->counts());
    }

    public function testADeletedProductTakesItsImageWithIt(): void
    {
        $image = basename($this->uploadImage());
        self::assertTrue(InMemoryProductImageStorage::has($image));

        $this->send(Request::METHOD_DELETE, $this->path('Étui'), null, 'user_admin');

        self::assertFalse(InMemoryProductImageStorage::has($image));
    }

    // ------------------------------------------------------------------ droits et forme des requetes

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_POST, false, ['title' => 'Neuf']])]
    #[TestWith([Request::METHOD_PATCH, true, ['price' => 3]])]
    #[TestWith([Request::METHOD_DELETE, true, null])]
    public function testOnlyAnAdministratorChangesTheProducts(string $method, bool $isItem, ?array $payload): void
    {
        $before = $this->storedCatalog();
        $path = $isItem ? $this->path('Étui') : self::PRODUCTS;

        self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, $path, $payload, null)[0]);
        self::assertSame(Response::HTTP_FORBIDDEN, $this->send($method, $path, $payload, 'user_member')[0]);
        self::assertSame(Response::HTTP_FORBIDDEN, $this->send($method, $path, $payload, 'user_moder')[0]);

        self::assertSame($before, $this->storedCatalog());
    }

    #[TestWith([Request::METHOD_POST, false, 'application/json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, false, 'application/xml', '<a/>', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/merge-patch+json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/json', '{"price":3}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PUT, true, 'application/json', '{"price":3}', Response::HTTP_METHOD_NOT_ALLOWED])]
    public function testARequestInTheWrongFormIsRefused(string $method, bool $isItem, string $type, string $body, int $code): void
    {
        $before = $this->storedCatalog();

        $response = $this->request($method, $isItem ? $this->path('Étui') : self::PRODUCTS, [
            'auth_bearer' => $this->getToken('user_admin'),
            'headers' => ['Content-Type' => $type],
            'body' => $body,
        ]);

        self::assertSame($code, $response?->getStatusCode());
        self::assertSame($before, $this->storedCatalog());
    }

    // ------------------------------------------------------------------ image

    /**
     * L'image envoyee ne sert a personne : elle ne doit pas rester dans le bucket.
     */
    public function testTheImageOfAnUnknownProductIsNotKept(): void
    {
        $response = $this->request(Request::METHOD_POST, self::UNKNOWN . '/image', [
            'auth_bearer' => $this->getToken('user_admin'),
            'headers' => ['Content-Type' => 'multipart/form-data', 'Accept-Language' => 'fr'],
            'extra' => ['files' => ['imageFile' => $this->getImage('product.jpg')]],
        ]);

        self::assertSame(Response::HTTP_NOT_FOUND, $response?->getStatusCode());
        self::assertSame('Produit introuvable.', $response->toArray(false)['detail'] ?? null);
        self::assertSame(0, InMemoryProductImageStorage::count());
    }

    public static function provideUploadImageProductSuccess(): Generator
    {
        yield 'JPEG 256x256' => [self::PLACEHOLDERS['IMAGES']['PRODUCT']];
        yield 'PNG' => [self::PLACEHOLDERS['IMAGES']['PRODUCT_PNG']];
        yield 'WebP' => [self::PLACEHOLDERS['IMAGES']['PRODUCT_WEBP']];
        yield 'JPEG 200x200, the minimum' => [self::PLACEHOLDERS['IMAGES']['PRODUCT_MIN_DIMENSION']];
        yield 'JPEG 2000x2000, the maximum' => [self::PLACEHOLDERS['IMAGES']['PRODUCT_MAX_DIMENSION']];
        yield 'JPEG of exactly app.product_image.max_size bytes' => [self::PLACEHOLDERS['IMAGES']['PRODUCT_MAX_SIZE']];
        yield 'PNG sent as product.jpg: the name is ignored' => [self::PLACEHOLDERS['IMAGES']['PNG_NAMED_JPG']];
    }

    #[DataProvider('provideUploadImageProductSuccess')]
    public function testUploadImageProductSuccess(string $image): void
    {
        $this->testSuccess(
            Request::METHOD_POST,
            $this->path('Étui') . '/image',
            $this->imageOptions($image),
            Response::HTTP_OK,
            [
                BaseTest::ASSERTION_TYPE['NOT_NULL'] => ['imageUrl'],
            ],
        );
    }

    public function testUploadImageProductReplacesThePreviousOne(): void
    {
        $first = $this->uploadImage();
        $second = $this->uploadImage();

        $this->assertMatchesRegularExpression('#^/uploads/images/catalog/product/[a-f0-9]{32}\.jpg$#', $second);
        $this->assertNotSame($first, $second);
        $this->assertFalse(InMemoryProductImageStorage::has(basename($first)));
        $this->assertTrue(InMemoryProductImageStorage::has(basename($second)));

        // Le produit relu porte la nouvelle image. La purge du cache n'est pas prouvee ici (cache
        // `array` par noyau en test) : `CacheInvalidationMiddlewareTest` la couvre.
        $product = $this->testSuccess(Request::METHOD_GET, $this->path('Étui'), [], Response::HTTP_OK);
        $this->assertSame($second, $product['imageUrl'] ?? null);
    }

    /**
     * Images refusees par le validateur de l'Infrastructure, avec le message attendu. Le DTO
     * ne verifie que la presence du fichier : tout le reste se joue ici.
     */
    public static function provideUploadImageProductRejectedImage(): Generator
    {
        $invalidDimensions = 'Product image dimensions must be between 200 and 2000 pixels.';

        yield 'GIF' => [self::PLACEHOLDERS['IMAGES']['GIF'], 'Invalid product image file type: image/gif.'];
        yield 'SVG' => [self::PLACEHOLDERS['IMAGES']['SVG'], 'Invalid product image file type: image/svg+xml.'];
        yield 'PDF' => [self::PLACEHOLDERS['IMAGES']['PDF'], 'Invalid product image file type: application/pdf.'];
        yield 'Plain text sent as product.jpg' => [
            self::PLACEHOLDERS['IMAGES']['TEXT_NAMED_JPG'],
            'Invalid product image file type: text/plain.',
        ];
        yield 'Empty file' => [self::PLACEHOLDERS['IMAGES']['EMPTY'], 'No product image file provided.'];
        yield 'Truncated JPEG' => [self::PLACEHOLDERS['IMAGES']['TRUNCATED'], 'Product image file is not a readable image.'];
        yield 'One byte over app.product_image.max_size' => [
            self::PLACEHOLDERS['IMAGES']['OVER_MAX_SIZE'],
            'Product image file exceeds the maximum allowed size (10485760 bytes).',
        ];
        yield 'Width below the minimum (199x200)' => [self::PLACEHOLDERS['IMAGES']['TOO_NARROW'], $invalidDimensions];
        yield 'Height below the minimum (200x199)' => [self::PLACEHOLDERS['IMAGES']['TOO_SHORT'], $invalidDimensions];
        yield 'Width above the maximum (2001x200)' => [self::PLACEHOLDERS['IMAGES']['TOO_WIDE'], $invalidDimensions];
        yield 'Height above the maximum (200x2001)' => [self::PLACEHOLDERS['IMAGES']['TOO_TALL'], $invalidDimensions];
        yield 'Both sides above the maximum (2400x1800)' => [self::PLACEHOLDERS['IMAGES']['TOO_LARGE'], $invalidDimensions];
        yield 'GIF, in French' => [
            self::PLACEHOLDERS['IMAGES']['GIF'],
            'Veuillez envoyer une image valide (PNG, JPEG ou WebP) : « image/gif » reçu.',
            'fr',
        ];
    }

    #[DataProvider('provideUploadImageProductRejectedImage')]
    public function testUploadImageProductRejectsImage(string $image, string $message, ?string $language = null): void
    {
        $this->testException(
            Request::METHOD_POST,
            $this->path('Étui') . '/image',
            $this->imageOptions($image, $language),
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => $message,
            ],
        );
    }

    public static function provideUploadImageProductException(): Generator
    {
        $adminToken = self::PLACEHOLDERS['TOKENS']['ADMIN'];
        $memberToken = self::PLACEHOLDERS['TOKENS']['MEMBER'];

        yield 'No role' => [
            [
                'extra' => [
                    'files' => [
                        'imageFile' => self::PLACEHOLDERS['IMAGES']['PRODUCT'],
                    ],
                ],
                'headers' => ['Content-Type' => 'multipart/form-data'],
            ],
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_UNAUTHORIZED,
                'message' => 'HTTP 401 returned',
            ],
        ];

        yield 'Not admin' => [
            [
                'extra' => [
                    'files' => [
                        'imageFile' => self::PLACEHOLDERS['IMAGES']['PRODUCT'],
                    ],
                ],
                'headers' => ['Content-Type' => 'multipart/form-data'],
                'auth_bearer' => $memberToken,
            ],
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_FORBIDDEN,
                'message' => 'Access Denied',
            ],
        ];

        yield 'Missing file' => [
            [
                'headers' => ['Content-Type' => 'multipart/form-data'],
                'auth_bearer' => $adminToken,
            ],
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'imageFile: This value should not be blank.',
            ],
        ];

        yield 'Unknown field sent as an array' => [
            [
                'extra' => ['parameters' => ['foo' => ['a' => 'x']]],
                'headers' => ['Content-Type' => 'multipart/form-data'],
                'auth_bearer' => $adminToken,
            ],
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'message' => 'imageFile: This value should not be blank.',
            ],
        ];

        $notFiles = [
            'Name of a file' => 'product.jpg',
            'Empty text' => '',
            'List' => ['product.jpg'],
            'File of the server' => ['path' => '/var/www/composer.json', 'originalName' => 'product.jpg', 'test' => true],
        ];

        foreach ($notFiles as $case => $value) {
            yield $case . ' instead of a file' => [
                [
                    'extra' => ['parameters' => ['imageFile' => $value]],
                    'headers' => ['Content-Type' => 'multipart/form-data'],
                    'auth_bearer' => $adminToken,
                ],
                [
                    'class' => ClientExceptionInterface::class,
                    'code' => Response::HTTP_BAD_REQUEST,
                    'message' => 'The input data is misformatted.',
                ],
            ];
        }

        yield 'Wrong content type header' => [
            [
                'extra' => [
                    'files' => [
                        'imageFile' => self::PLACEHOLDERS['IMAGES']['PRODUCT'],
                    ],
                ],
                'headers' => ['Content-Type' => 'application/json'],
                'auth_bearer' => $adminToken,
            ],
            [
                'class' => ClientExceptionInterface::class,
                'code' => Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
                'message' => 'The content-type "application/json" is not supported.',
            ],
        ];
    }

    #[DataProvider('provideUploadImageProductException')]
    public function testUploadImageProductException(
        array $options,
        array $exception,
    ): void {
        $this->testException(
            Request::METHOD_POST,
            $this->path('Étui') . '/image',
            $options,
            $exception
        );
    }

    private function uploadImage(): string
    {
        $result = $this->testSuccess(
            Request::METHOD_POST,
            $this->path('Étui') . '/image',
            $this->imageOptions(self::PLACEHOLDERS['IMAGES']['PRODUCT']),
            Response::HTTP_OK,
        );
        $url = $result['imageUrl'] ?? null;
        self::assertIsString($url);

        return $url;
    }

    /**
     * @return array<string, mixed>
     */
    private function imageOptions(string $image, ?string $language = null): array
    {
        $headers = ['Content-Type' => 'multipart/form-data'];

        if (null !== $language) {
            $headers['Accept-Language'] = $language;
        }

        return [
            'auth_bearer' => self::PLACEHOLDERS['TOKENS']['ADMIN'],
            'headers' => $headers,
            'extra' => ['files' => ['imageFile' => $image]],
        ];
    }

    // ------------------------------------------------------------------ aides

    private function path(string $title): string
    {
        return self::PRODUCTS . '/' . $this->ids[$title];
    }

    /**
     * Un produit tel que l'administrateur le voit, categorie comprise.
     *
     * @return array<string, mixed>
     */
    private function shown(string $title): array
    {
        [$code, $product] = $this->send(Request::METHOD_GET, $this->path($title), null, 'user_admin');
        self::assertSame(Response::HTTP_OK, $code);

        return $product;
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array{list<string>, string, string} les titres de la page, le nombre de produits, de pages
     */
    private function titles(array $query): array
    {
        [$products, $total, $pages] = $this->listed(self::PRODUCTS, $query, null);

        return [array_column($products, 'title'), $total, $pages];
    }

    /**
     * @return array<string, int> le nombre de produits que chaque categorie affiche
     */
    private function counts(): array
    {
        return array_column($this->listed(self::CATEGORIES, ['order' => ['title' => 'asc']], null)[0], 'nbProduct', 'title');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'title' => 'Neuf',
            'subtitle' => 'Un sous-titre',
            'description' => 'Une description',
            'price' => 12.5,
            'category' => self::CATEGORIES . '/' . $this->ids['Vide'],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{int, array<string, mixed>}
     */
    private function create(array $payload): array
    {
        return $this->send(Request::METHOD_POST, self::PRODUCTS, $payload + $this->payload(), 'user_admin');
    }
}
