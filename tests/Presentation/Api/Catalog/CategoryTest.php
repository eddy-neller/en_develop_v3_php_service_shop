<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Catalog;

use App\Tests\Presentation\Api\BaseTest;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Les categories du catalogue : lues par tous, tenues par un administrateur.
 */
final class CategoryTest extends BaseTest
{
    use CatalogTestDataTrait;

    private const string CATEGORIES = self::URL_API . 'shop/categories';

    private const string UNKNOWN = self::CATEGORIES . '/5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f';

    private const string MISFORMATTED = 'The input data is misformatted.';

    /** @var array<string, string> titre => identifiant */
    private array $ids = [];

    /**
     * Vêtements (jour 1)
     *   ├─ Étuis (jour 3), 2 produits
     *   │    └─ atelier (jour 4)
     *   └─ Zèbre (jour 2)
     * Bazar (jour 5).
     */
    protected function seedTestData(): void
    {
        $this->ids['Vêtements'] = $this->giveCategory('Vêtements', 1);
        $this->ids['Zèbre'] = $this->giveCategory('Zèbre', 2, $this->ids['Vêtements'], 'Des rayures (100%)');
        $this->ids['Étuis'] = $this->giveCategory('Étuis', 3, $this->ids['Vêtements']);
        $this->ids['atelier'] = $this->giveCategory('atelier', 4, $this->ids['Étuis']);
        $this->ids['Bazar'] = $this->giveCategory('Bazar', 5, description: 'Pour l\'été');
        $this->giveProduct('Housse', $this->ids['Étuis'], 3);
        $this->giveProduct('Pochette', $this->ids['Étuis'], 3);
    }

    // ------------------------------------------------------------------ liste

    public function testTheListShowsTheCategoriesWithoutTheirTree(): void
    {
        self::assertSame(
            [[$this->summary('Étuis', 3, 2, 2, true, 'etuis')], '1', '1'],
            $this->listed(self::CATEGORIES, ['q' => 'etuis'], null),
        );
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $expected
     */
    #[DataProvider('provideLists')]
    public function testTheCategoriesAreListed(array $query, array $expected, string $total = '5', string $pages = '1'): void
    {
        self::assertSame([$expected, $total, $pages], $this->titles($query));
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: list<string>, 2?: string, 3?: string}>
     */
    public static function provideLists(): Generator
    {
        $newest = ['Bazar', 'atelier', 'Étuis', 'Zèbre', 'Vêtements'];

        yield 'Newest first' => [[], $newest];
        yield 'First page' => [['itemsPerPage' => 2], ['Bazar', 'atelier'], '5', '3'];
        yield 'Last page' => [['itemsPerPage' => 2, 'page' => 3], ['Vêtements'], '5', '3'];
        yield 'Beyond the last page' => [['page' => 9], []];

        foreach (['0', '-1', 'abc', '1.5', ''] as $value) {
            yield sprintf('Page and size "%s"', $value) => [['page' => $value, 'itemsPerPage' => $value], $newest];
        }

        yield 'Roots' => [['root' => 'true'], ['Bazar', 'Vêtements'], '2'];
        yield 'Roots, not asked' => [['root' => 'false'], $newest];
        yield 'First level' => [['level' => 1], ['Bazar', 'Vêtements'], '2'];
        yield 'Third level' => [['level' => 3], ['atelier'], '1'];
        yield 'Level without category' => [['level' => 9], [], '0', '0'];
        yield 'Level and search' => [['level' => 2, 'q' => 'e'], ['Étuis', 'Zèbre'], '2'];

        // Dans le titre ou la description, sans casse ni accents.
        yield 'Search without accent' => [['q' => ' ETUI '], ['Étuis'], '1'];
        yield 'Search with an accent too many' => [['q' => 'âtélier'], ['atelier'], '1'];
        yield 'Search in the description' => [['q' => "L'ETE"], ['Bazar'], '1'];
        yield 'Search signs' => [['q' => '(100%)'], ['Zèbre'], '1'];
        yield 'Search that is not a pattern' => [['q' => '.*'], [], '0', '0'];

        yield 'By title' => [['order' => ['title' => 'asc']], ['atelier', 'Bazar', 'Étuis', 'Vêtements', 'Zèbre']];
        yield 'By title, backwards' => [['order' => ['title' => 'desc']], ['Zèbre', 'Vêtements', 'Étuis', 'Bazar', 'atelier']];
        yield 'By level, then by title' => [['order' => ['level' => 'asc', 'title' => 'desc']], ['Vêtements', 'Bazar', 'Zèbre', 'Étuis', 'atelier']];
        yield 'By number of products' => [['order' => ['nbProduct' => 'desc', 'title' => 'asc'], 'itemsPerPage' => 2], ['Étuis', 'atelier'], '5', '3'];
        yield 'Oldest first' => [['order' => ['createdAt' => 'asc']], array_reverse($newest)];

        // Ce qui ne se lit pas est ignore : la liste revient entiere.
        yield 'Unreadable filters' => [['level' => 'abc', 'parent' => 'abc', 'root' => 'abc', 'q' => "\xFF"], $newest];
        yield 'Negative or decimal level' => [['level' => '-1'], $newest];
        yield 'Filters given as lists' => [['level' => ['$gt' => 0], 'parent' => ['$ne' => 'x'], 'root' => ['1'], 'q' => ['a']], $newest];
        yield 'Unknown filter' => [['slug' => 'bazar'], $newest];
        yield 'Unknown sort' => [['order' => ['description' => 'asc']], $newest];
        yield 'Unknown direction' => [['order' => ['title' => 'up']], $newest];
        yield 'Sort without direction' => [['order' => 'title'], $newest];
    }

    public function testTheChildrenOfACategoryAreListed(): void
    {
        $expected = [['Étuis', 'Zèbre'], '2', '1'];

        self::assertSame($expected, $this->titles(['parent' => $this->ids['Vêtements']]));
        self::assertSame($expected, $this->titles(['parent' => strtoupper($this->ids['Vêtements'])]));
        self::assertSame($expected, $this->titles(['parent' => $this->path('Vêtements')]));
        self::assertSame([[], '0', '0'], $this->titles(['parent' => $this->ids['Bazar']]));
        self::assertSame([[], '0', '0'], $this->titles(['parent' => basename(self::UNKNOWN)]));
    }

    // ------------------------------------------------------------------ fiche

    public function testACategoryIsShownWithItsParentAndItsChildren(): void
    {
        $expected = [
            'id' => $this->ids['Étuis'],
            'title' => 'Étuis',
            'nbProduct' => 2,
            'slug' => 'etuis',
            'parent' => $this->relative('Vêtements', 1, 1, 0, true, 'vetements'),
            'children' => [$this->relative('atelier', 4, 3, 0, false, 'atelier')],
            'level' => 2,
            'hasChildren' => true,
            'createdAt' => self::dayOf(3),
            'updatedAt' => self::dayOf(3),
        ];

        self::assertSame([Response::HTTP_OK, $expected], $this->send(Request::METHOD_GET, $this->path('Étuis'), null, null));
        self::assertSame([Response::HTTP_OK, $expected], $this->send(Request::METHOD_GET, self::CATEGORIES . '/' . strtoupper($this->ids['Étuis']), null, 'user_member'));
    }

    public function testACategoryAloneHasNeitherParentNorChildren(): void
    {
        self::assertSame([Response::HTTP_OK, [
            'id' => $this->ids['Bazar'],
            'title' => 'Bazar',
            'description' => 'Pour l\'été',
            'nbProduct' => 0,
            'slug' => 'bazar',
            'level' => 1,
            'hasChildren' => false,
            'createdAt' => self::dayOf(5),
            'updatedAt' => self::dayOf(5),
        ]], $this->send(Request::METHOD_GET, $this->path('Bazar'), null, null));
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_GET, null])]
    #[TestWith([Request::METHOD_PATCH, ['title' => 'Neuf']])]
    #[TestWith([Request::METHOD_DELETE, null])]
    public function testAnUnknownCategoryIsNotFound(string $method, ?array $payload): void
    {
        $this->fails($method, self::UNKNOWN, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Category not found.');
        $this->fails($method, self::UNKNOWN, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Catégorie introuvable.', 'fr');

        self::assertSame(Response::HTTP_NOT_FOUND, $this->send($method, self::CATEGORIES . '/abc', $payload, 'user_admin')[0]);
    }

    // ------------------------------------------------------------------ creation

    public function testACategoryIsCreatedAtTheRoot(): void
    {
        [$code, $category] = $this->create(['title' => ' Écharpes & bonnets ', 'description' => ' De la laine ']);

        self::assertSame(Response::HTTP_CREATED, $code);
        self::assertGreaterThan(self::dayOf(28), $category['createdAt']);
        self::assertSame([
            'id' => $category['id'],
            'title' => 'Écharpes & bonnets',
            'description' => 'De la laine',
            'nbProduct' => 0,
            'slug' => 'echarpes-bonnets',
            'level' => 1,
            'hasChildren' => false,
            'createdAt' => $category['createdAt'],
            'updatedAt' => $category['createdAt'],
        ], $category);
        self::assertSame([Response::HTTP_OK, $category], $this->send(Request::METHOD_GET, self::CATEGORIES . '/' . $category['id'], null, null));
    }

    public function testACategoryIsCreatedUnderAnother(): void
    {
        [$code, $category] = $this->create(['title' => 'Aiguilles', 'parent' => $this->path('atelier')]);

        self::assertSame([Response::HTTP_CREATED, 4, 'atelier', true], [$code, $category['level'], $category['parent']['title'] ?? null, $category['parent']['hasChildren'] ?? null]);
        $parent = $this->shown('atelier');
        self::assertSame([true, ['Aiguilles']], [$parent['hasChildren'], array_column($parent['children'], 'title')]);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideAcceptedCategories')]
    public function testACategoryIsCreatedWith(array $payload, array $expected): void
    {
        [$code, $category] = $this->create($payload);

        self::assertSame(Response::HTTP_CREATED, $code, $category['detail'] ?? '');
        self::assertSame($expected, ['description' => $category['description'] ?? null] + array_intersect_key($category, $expected));
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideAcceptedCategories(): Generator
    {
        yield 'Title alone' => [['title' => 'ab'], ['description' => null, 'title' => 'ab']];
        yield 'Nothing else, said aloud' => [['title' => 'ab', 'description' => null, 'parent' => null], ['description' => null, 'level' => 1]];
        // Deux octets par caractere : la borne compte des caracteres.
        yield 'Longest texts, with accents' => [
            ['title' => str_repeat('é', 100), 'description' => str_repeat('é', 1000)],
            ['description' => str_repeat('é', 1000), 'title' => str_repeat('é', 100), 'slug' => str_repeat('e', 100)],
        ];
        // Les espaces autour ne sont pas enregistres : ils ne comptent pas.
        yield 'Longest texts, with spaces around' => [
            ['title' => ' ' . str_repeat('a', 100) . "\n", 'description' => ' ' . str_repeat('a', 1000) . "\n"],
            ['description' => str_repeat('a', 1000), 'title' => str_repeat('a', 100)],
        ];
        // Tenus par le serveur.
        yield 'What the administrator does not choose' => [
            ['title' => 'Neuf', 'slug' => 'autre', 'level' => 4, 'nbProduct' => 9, 'hasChildren' => true],
            ['description' => null, 'nbProduct' => 0, 'slug' => 'neuf', 'level' => 1, 'hasChildren' => false],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedCreations')]
    public function testARefusedCreationStoresNothing(array $payload, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->storedCatalog();

        $this->fails(Request::METHOD_POST, self::CATEGORIES, $payload + ['title' => 'Neuf'], 'user_admin', $code, $detail, $language);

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

        yield 'Title too short' => [['title' => 'a'], $invalid, 'title: The title must be at least 2 characters long.'];
        yield 'Title too short without its spaces' => [['title' => ' a '], $invalid, 'title: The title must be at least 2 characters long.'];
        yield 'Title too long' => [['title' => str_repeat('é', 101)], $invalid, 'title: The title must be at most 100 characters long.'];
        yield 'Title of signs' => [['title' => '???'], $invalid, 'The title must contain at least one letter or digit.'];
        yield 'Title of pictures, in French' => [['title' => '🎸🎸'], $invalid, 'Le titre doit contenir au moins une lettre ou un chiffre.', 'fr'];
        yield 'Description empty' => [['description' => ''], $invalid, 'description: The description must be at least 2 characters long.'];
        yield 'Description made of spaces' => [['description' => '   '], $invalid, 'description: The description must be at least 2 characters long.'];
        yield 'Description too long' => [['description' => str_repeat('é', 1001)], $invalid, 'description: The description must be at most 1000 characters long.'];
        yield 'Both, in French' => [
            ['title' => 'a', 'description' => 'a'],
            $invalid,
            "title: Le titre doit contenir au moins 2 caractères.\ndescription: La description doit contenir au moins 2 caractères.",
            'fr',
        ];

        yield 'Title already used' => [['title' => ' Bazar '], Response::HTTP_CONFLICT, 'Category title is already used.'];
        yield 'Title that gives the same address' => [['title' => 'BÂZAR !'], Response::HTTP_CONFLICT, 'Une catégorie porte déjà ce titre.', 'fr'];

        foreach (['title', 'description'] as $field) {
            yield ucfirst($field) . ' is a number' => [[$field => 12], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
            yield ucfirst($field) . ' is a list' => [[$field => ['Neuf']], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        }

        yield 'Unknown parent' => [['parent' => self::UNKNOWN], Response::HTTP_NOT_FOUND, 'Category not found.'];
        yield 'Parent without its path' => [['parent' => 'abc'], Response::HTTP_BAD_REQUEST, 'Invalid IRI "abc".'];
        yield 'Parent is an object' => [['parent' => ['title' => 'Bazar']], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedCreations(): Generator
    {
        yield 'Title null' => [['title' => null], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Title empty' => [['title' => ''], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: This value should not be blank.'];
        yield 'Title made of spaces' => [['title' => '   '], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: This value should not be blank.'];
        yield 'An identifier is not chosen' => [['id' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f'], Response::HTTP_BAD_REQUEST, 'Update is not allowed for this operation.'];
    }

    public function testACategoryNeedsATitle(): void
    {
        $this->fails(Request::METHOD_POST, self::CATEGORIES, [], 'user_admin', Response::HTTP_UNPROCESSABLE_ENTITY, 'title: This value should not be blank.');
        $this->fails(Request::METHOD_POST, self::CATEGORIES, ['description' => 'Une description'], 'user_admin', Response::HTTP_UNPROCESSABLE_ENTITY, 'title: Cette valeur ne doit pas être vide.', 'fr');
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
        $before = $this->shown('Zèbre');

        [$code, $after] = $this->send(Request::METHOD_PATCH, $this->path('Zèbre'), $patch, 'user_admin');

        self::assertSame(Response::HTTP_OK, $code, $after['detail'] ?? '');
        self::assertGreaterThan($before['updatedAt'], $after['updatedAt']);
        self::assertSame(array_replace($before, $expected, ['updatedAt' => $after['updatedAt']]), $after);
        self::assertSame($after, $this->shown('Zèbre'));
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function provideUpdates(): Generator
    {
        yield 'Title, and its address' => [['title' => ' Rayures & co '], ['title' => 'Rayures & co', 'slug' => 'rayures-co']];
        yield 'Same title in capitals' => [['title' => 'ZÈBRE'], ['title' => 'ZÈBRE']];
        yield 'Same title' => [['title' => 'Zèbre'], []];
        yield 'Description' => [['description' => ' Du noir '], ['description' => 'Du noir']];
        yield 'What the administrator does not choose' => [['description' => 'Du noir', 'slug' => 'autre', 'level' => 9, 'nbProduct' => 9], ['description' => 'Du noir']];
    }

    #[TestWith([[]])]
    #[TestWith([['title' => null]])]
    public function testAnUpdateThatAsksNothingChangesNothing(array $patch): void
    {
        $before = $this->storedCatalog();

        self::assertSame([Response::HTTP_OK, $this->shown('Zèbre')], $this->send(Request::METHOD_PATCH, $this->path('Zèbre'), $patch, 'user_admin'));
        self::assertSame($before, $this->storedCatalog());
    }

    /**
     * Merge Patch : un champ absent garde sa valeur, `null` l'efface.
     */
    public function testNullErasesTheDescription(): void
    {
        $after = $this->send(Request::METHOD_PATCH, $this->path('Zèbre'), ['description' => null], 'user_admin')[1];

        self::assertArrayNotHasKey('description', $after);
        self::assertSame($after, $this->shown('Zèbre'));
    }

    /**
     * Ses descendantes la suivent : leur niveau aussi.
     */
    public function testACategoryMovesWithItsDescendants(): void
    {
        [$code, $moved] = $this->send(Request::METHOD_PATCH, $this->path('Étuis'), ['parent' => null], 'user_admin');

        self::assertSame([Response::HTTP_OK, 1, null], [$code, $moved['level'], $moved['parent'] ?? null]);
        self::assertSame([2, 'Étuis'], [$this->shown('atelier')['level'], $this->shown('atelier')['parent']['title']]);
        self::assertSame(['Zèbre'], array_column($this->shown('Vêtements')['children'], 'title'));

        $this->send(Request::METHOD_PATCH, $this->path('Étuis'), ['parent' => $this->path('Zèbre')], 'user_admin');

        self::assertSame([3, 'Zèbre'], [$this->shown('Étuis')['level'], $this->shown('Étuis')['parent']['title']]);
        self::assertSame(4, $this->shown('atelier')['level']);
        self::assertSame([['atelier'], '1', '1'], $this->titles(['parent' => $this->ids['Étuis']]));
    }

    /**
     * @param array<string, mixed> $patch
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedUpdates')]
    public function testARefusedUpdateLeavesTheCategory(array $patch, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->storedCatalog();

        $this->fails(Request::METHOD_PATCH, $this->path('Zèbre'), $patch, 'user_admin', $code, $detail, $language);

        self::assertSame($before, $this->storedCatalog());
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedUpdates(): Generator
    {
        yield 'Title empty' => [['title' => ''], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: The title must be at least 2 characters long.'];
        yield 'Title made of spaces' => [['title' => '   '], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: The title must be at least 2 characters long.'];
        yield 'A good change beside a wrong one' => [['description' => 'Du noir', 'title' => 'a'], Response::HTTP_UNPROCESSABLE_ENTITY, 'title: The title must be at least 2 characters long.'];
        yield 'Identifier of another category' => [
            ['id' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f', 'title' => 'Neuf'],
            Response::HTTP_BAD_REQUEST,
            'The iri "' . self::UNKNOWN . '" does not reference the correct resource.',
        ];
    }

    /**
     * Une boucle couperait la branche de l'arbre : plus aucune racine n'y menerait.
     */
    #[TestWith(['Vêtements', 'Category cannot be its own parent.', 'Une catégorie ne peut pas être sa propre parente.'])]
    #[TestWith(['Étuis', 'Category cannot be moved below one of its descendants.', "Une catégorie ne peut pas être déplacée sous l'une de ses descendantes."])]
    #[TestWith(['atelier', 'Category cannot be moved below one of its descendants.', "Une catégorie ne peut pas être déplacée sous l'une de ses descendantes."])]
    public function testACategoryDoesNotMoveIntoItsOwnBranch(string $parent, string $detail, string $inFrench): void
    {
        $before = $this->storedCatalog();
        $patch = ['title' => 'Neuf', 'parent' => $this->path($parent)];

        $this->fails(Request::METHOD_PATCH, $this->path('Vêtements'), $patch, 'user_admin', Response::HTTP_BAD_REQUEST, $detail);
        $this->fails(Request::METHOD_PATCH, $this->path('Vêtements'), $patch, 'user_admin', Response::HTTP_BAD_REQUEST, $inFrench, 'fr');

        self::assertSame($before, $this->storedCatalog());
    }

    // ------------------------------------------------------------------ suppression

    public function testACategoryIsDeletedOnce(): void
    {
        self::assertSame([Response::HTTP_NO_CONTENT, []], $this->send(Request::METHOD_DELETE, $this->path('atelier'), null, 'user_admin'));

        $this->fails(Request::METHOD_GET, $this->path('atelier'), null, null, Response::HTTP_NOT_FOUND, 'Category not found.');
        $this->fails(Request::METHOD_DELETE, $this->path('atelier'), null, 'user_admin', Response::HTTP_NOT_FOUND, 'Category not found.');
        self::assertFalse($this->shown('Étuis')['hasChildren']);
        self::assertSame('4', $this->titles([])[1]);
    }

    public function testACategoryIsDeletedOnlyWhenItIsEmpty(): void
    {
        $before = $this->storedCatalog();

        foreach (['Vêtements', 'Étuis'] as $title) {
            $this->fails(Request::METHOD_DELETE, $this->path($title), null, 'user_admin', Response::HTTP_CONFLICT, 'Category must have no products or children before deletion.');
        }

        $this->fails(Request::METHOD_DELETE, $this->path('Étuis'), null, 'user_admin', Response::HTTP_CONFLICT, "Une catégorie qui a des produits ou des sous-catégories ne peut pas être supprimée. Déplacez-les ou supprimez-les d'abord.", 'fr');
        self::assertSame($before, $this->storedCatalog());

        // Sans sa sous-categorie, il lui reste ses deux produits.
        $this->send(Request::METHOD_DELETE, $this->path('atelier'), null, 'user_admin');
        self::assertSame(Response::HTTP_CONFLICT, $this->send(Request::METHOD_DELETE, $this->path('Étuis'), null, 'user_admin')[0]);

        foreach ($this->listed(self::URL_API . 'shop/products', ['category' => $this->ids['Étuis']], null)[0] as $product) {
            $this->send(Request::METHOD_DELETE, self::URL_API . 'shop/products/' . $product['id'], null, 'user_admin');
        }

        self::assertSame(Response::HTTP_NO_CONTENT, $this->send(Request::METHOD_DELETE, $this->path('Étuis'), null, 'user_admin')[0]);
    }

    // ------------------------------------------------------------------ droits et forme des requetes

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_POST, false, ['title' => 'Neuf']])]
    #[TestWith([Request::METHOD_PATCH, true, ['title' => 'Neuf']])]
    #[TestWith([Request::METHOD_DELETE, true, null])]
    public function testOnlyAnAdministratorChangesTheCategories(string $method, bool $isItem, ?array $payload): void
    {
        $before = $this->storedCatalog();
        $path = $isItem ? $this->path('Bazar') : self::CATEGORIES;

        self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, $path, $payload, null)[0]);
        self::assertSame(Response::HTTP_FORBIDDEN, $this->send($method, $path, $payload, 'user_member')[0]);
        self::assertSame(Response::HTTP_FORBIDDEN, $this->send($method, $path, $payload, 'user_moder')[0]);

        self::assertSame($before, $this->storedCatalog());
    }

    #[TestWith([Request::METHOD_POST, false, 'application/json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, false, 'application/xml', '<a/>', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/merge-patch+json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/json', '{"title":"Neuf"}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PUT, true, 'application/json', '{"title":"Neuf"}', Response::HTTP_METHOD_NOT_ALLOWED])]
    public function testARequestInTheWrongFormIsRefused(string $method, bool $isItem, string $type, string $body, int $code): void
    {
        $before = $this->storedCatalog();

        $response = $this->request($method, $isItem ? $this->path('Bazar') : self::CATEGORIES, [
            'auth_bearer' => $this->getToken('user_admin'),
            'headers' => ['Content-Type' => $type],
            'body' => $body,
        ]);

        self::assertSame($code, $response?->getStatusCode());
        self::assertSame($before, $this->storedCatalog());
    }

    // ------------------------------------------------------------------ aides

    private function path(string $title): string
    {
        return self::CATEGORIES . '/' . $this->ids[$title];
    }

    /**
     * @return array<string, mixed>
     */
    private function shown(string $title): array
    {
        [$code, $category] = $this->send(Request::METHOD_GET, $this->path($title), null, null);
        self::assertSame(Response::HTTP_OK, $code);

        return $category;
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array{list<string>, string, string} les titres de la page, le nombre de categories, de pages
     */
    private function titles(array $query): array
    {
        [$categories, $total, $pages] = $this->listed(self::CATEGORIES, $query, null);

        return [array_column($categories, 'title'), $total, $pages];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{int, array<string, mixed>}
     */
    private function create(array $payload): array
    {
        return $this->send(Request::METHOD_POST, self::CATEGORIES, $payload, 'user_admin');
    }

    /**
     * Une categorie telle que la liste la montre.
     *
     * @return array<string, mixed>
     */
    private function summary(string $title, int $day, int $level, int $nbProduct, bool $hasChildren, string $slug): array
    {
        return [
            'id' => $this->ids[$title],
            'title' => $title,
            'nbProduct' => $nbProduct,
            'slug' => $slug,
            'level' => $level,
            'hasChildren' => $hasChildren,
            'createdAt' => self::dayOf($day),
        ];
    }

    /**
     * Une categorie telle que la fiche d'une autre la montre : sans sa propre parente ni ses enfants.
     *
     * @return array<string, mixed>
     */
    private function relative(string $title, int $day, int $level, int $nbProduct, bool $hasChildren, string $slug): array
    {
        return $this->summary($title, $day, $level, $nbProduct, $hasChildren, $slug) + ['updatedAt' => self::dayOf($day)];
    }
}
