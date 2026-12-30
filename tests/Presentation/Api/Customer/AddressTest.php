<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Customer;

use App\Application\Customer\Port\CustomerRepositoryInterface;
use App\Application\Shared\Port\TransactionalInterface;
use App\Domain\Customer\Model\Customer;
use App\Domain\Customer\ValueObject\UserAccountId;
use App\Tests\Presentation\Api\BaseTest;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ce qu'un client fait de ses adresses. `user_member` en a une au depart, `user_member_1` aucune. Le cas
 * d'un client desactive est dans `CustomerTest`.
 */
final class AddressTest extends BaseTest
{
    use CustomerTestDataTrait;

    private const string ADDRESSES = self::URL_API . 'shop/me/addresses';

    private const string UNKNOWN = self::ADDRESSES . '/5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f';

    private const string MISFORMATTED = 'The input data is misformatted.';

    private const string NOT_FOUND = 'Address not found.';

    private const string SEEDED_AT = '2025-01-01T10:00:00+01:00';

    private const array PAYLOAD = [
        'name' => 'Bureau',
        'firstname' => 'Zoé',
        'lastname' => 'De La Tour',
        'company' => 'En Develop',
        'address' => '42 avenue de la République',
        'zip' => '69001',
        'city' => 'Lyon',
        'country' => 'France',
        'phone' => '+33 4 05 06 07 08',
    ];

    /** Champ => nom dans le message, longueur la plus grande. La plus petite est de deux partout. */
    private const array FIELDS = [
        'name' => ['name', 100],
        'firstname' => ['firstname', 32],
        'lastname' => ['lastname', 32],
        'company' => ['company', 50],
        'address' => ['address', 150],
        'zip' => ['zipcode', 30],
        'city' => ['city', 50],
        'country' => ['country', 50],
        'phone' => ['phone', 30],
    ];

    protected function seedTestData(): void
    {
        $this->seedCustomerTestData();
    }

    // ------------------------------------------------------------------ lecture

    public function testACustomerSeesOnlyTheirOwnAddresses(): void
    {
        $seeded = [
            'id' => $this->firstId('user_member'),
            'name' => CustomerTestDataSeeder::SEED_ADDRESS_LABEL,
            'firstname' => 'John',
            'lastname' => 'Doe',
            'company' => 'Acme',
            'address' => '1 rue de la Paix',
            'zip' => '75000',
            'city' => 'Paris',
            'country' => 'France',
            'phone' => '0102030405',
            'isDefault' => true,
            'createdAt' => self::SEEDED_AT,
            'updatedAt' => self::SEEDED_AT,
        ];

        self::assertSame([[$seeded], '1', '1'], $this->listed(self::ADDRESSES, [], 'user_member'));
        self::assertSame([Response::HTTP_OK, $seeded], $this->send(Request::METHOD_GET, $this->path(), null, 'user_member'));
        self::assertSame([Response::HTTP_OK, $seeded], $this->send(Request::METHOD_GET, self::ADDRESSES . '/' . strtoupper($seeded['id']), null, 'user_member'));

        self::assertSame([[], '0', '0'], $this->listed(self::ADDRESSES, [], 'user_member_1'));
        self::assertSame([[], '0', '0'], $this->listed(self::ADDRESSES, [], 'user_admin'));
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $expected
     */
    #[DataProvider('provideLists')]
    public function testTheAddressesAreListed(array $query, array $expected, string $total = '4', string $pages = '1'): void
    {
        $this->give('user_member_1', ['Zebre' => ['Évry', 'France', 3], 'atelier' => ['Paris', 'france', 1], 'École' => ['évreux', 'Belgique', 2], 'Bureau' => ['Lyon', 'France', 4]]);

        [$addresses, $count, $size] = $this->listed(self::ADDRESSES, $query, 'user_member_1');

        self::assertSame([$expected, $total, $pages], [array_column($addresses, 'name'), $count, $size]);
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: list<string>, 2?: string, 3?: string}>
     */
    public static function provideLists(): Generator
    {
        $everything = ['Zebre', 'atelier', 'École', 'Bureau'];

        yield 'In the order they were added' => [[], $everything];
        yield 'First page' => [['itemsPerPage' => 3], ['Zebre', 'atelier', 'École'], '4', '2'];
        yield 'Second page' => [['itemsPerPage' => 3, 'page' => 2], ['Bureau'], '4', '2'];
        yield 'Beyond the last page' => [['page' => 9], []];

        foreach (['0', '-1', 'abc', '1.5', ''] as $value) {
            yield sprintf('Page and size "%s"', $value) => [['page' => $value, 'itemsPerPage' => $value], $everything];
        }

        yield 'Part of the name, any case' => [['name' => ' EAU '], ['Bureau'], '1'];
        yield 'Part of the city, any case' => [['city' => 'ÉV'], ['Zebre', 'École'], '2'];
        yield 'Name and city' => [['name' => 'e', 'city' => 'paris'], ['atelier'], '1'];
        yield 'The whole country' => [['country' => 'France'], ['Zebre', 'Bureau'], '2'];
        yield 'Part of the country' => [['country' => 'Fran'], [], '0', '0'];
        yield 'Nothing found' => [['name' => '%'], [], '0', '0'];
        yield 'Filter and page' => [['country' => 'France', 'itemsPerPage' => 1, 'page' => 2], ['Bureau'], '2', '2'];

        // Ni la casse ni les accents ne comptent.
        yield 'By name' => [['order' => ['name' => 'asc']], ['atelier', 'Bureau', 'École', 'Zebre']];
        yield 'By name, backwards' => [['order' => ['name' => 'desc']], ['Zebre', 'École', 'Bureau', 'atelier']];
        yield 'By city' => [['order' => ['city' => 'asc']], ['École', 'Zebre', 'Bureau', 'atelier']];
        yield 'By country, then by name' => [['order' => ['country' => 'asc', 'name' => 'desc']], ['École', 'Zebre', 'Bureau', 'atelier']];
        yield 'Oldest first' => [['order' => ['createdAt' => 'asc']], ['atelier', 'École', 'Zebre', 'Bureau']];
        yield 'Newest first' => [['order' => ['createdAt' => 'desc']], ['Bureau', 'Zebre', 'École', 'atelier']];

        // Ce qui ne se lit pas est ignore : la liste revient entiere.
        yield 'Filters given as lists' => [['name' => ['a'], 'city' => ['a'], 'country' => ['a']], $everything];
        yield 'Unknown filter' => [['isDefault' => 'true'], $everything];
        yield 'Unknown sort' => [['order' => ['zip' => 'desc']], $everything];
        yield 'Unknown direction' => [['order' => ['name' => 'up']], $everything];
    }

    /**
     * Trois ajouts a la suite tiennent souvent dans la meme seconde, que la reponse n'affiche pas plus
     * finement : le tri, lui, doit les departager.
     */
    public function testAddressesAddedInTheSameSecondAreSorted(): void
    {
        foreach (['Un', 'Deux', 'Trois'] as $name) {
            $this->add(['name' => $name], 'user_member_1');
        }

        self::assertSame(['Trois', 'Deux', 'Un'], array_column($this->listed(self::ADDRESSES, ['order' => ['createdAt' => 'desc']], 'user_member_1')[0], 'name'));
    }

    // ------------------------------------------------------------------ ajout

    public function testAnAddressIsAdded(): void
    {
        $before = $this->stored('user_member_1');

        [$code, $address] = $this->add();

        self::assertSame(Response::HTTP_CREATED, $code);
        self::assertGreaterThan(self::SEEDED_AT, $address['createdAt']);
        // Elle rejoint l'adresse par defaut, elle ne la remplace pas.
        self::assertSame(['id' => $address['id']] + self::PAYLOAD + ['isDefault' => false, 'createdAt' => $address['createdAt'], 'updatedAt' => $address['createdAt']], $address);
        self::assertSame([Response::HTTP_OK, $address], $this->send(Request::METHOD_GET, self::ADDRESSES . '/' . $address['id'], null, 'user_member'));
        self::assertSame([CustomerTestDataSeeder::SEED_ADDRESS_LABEL => true, 'Bureau' => false], $this->defaults('user_member'));
        self::assertSame($before, $this->stored('user_member_1'));
    }

    public function testTheFirstAddressIsTheDefaultOne(): void
    {
        $this->add(['name' => 'Maison'], 'user_member_1');
        $this->add(['name' => 'Bureau'], 'user_member_1');

        self::assertSame(['Maison' => true, 'Bureau' => false], $this->defaults('user_member_1'));
    }

    /**
     * @param array<string, mixed> $changes
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideAcceptedAddresses')]
    public function testAnAddressIsAddedWith(array $changes, array $expected): void
    {
        [$code, $address] = $this->add($changes);

        self::assertSame(Response::HTTP_CREATED, $code, $address['detail'] ?? '');
        self::assertSame($expected, array_intersect_key($address, $expected));
        self::assertSame($address, $this->send(Request::METHOD_GET, self::ADDRESSES . '/' . $address['id'], null, 'user_member')[1]);
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideAcceptedAddresses(): Generator
    {
        $longest = array_map(static fn (array $field): string => str_repeat('é', $field[1]), self::FIELDS);

        yield 'Spaces around' => [array_map(static fn (string $value): string => ' ' . $value . ' ', self::PAYLOAD), self::PAYLOAD];
        yield 'Shortest texts' => [array_fill_keys(array_keys(self::FIELDS), 'ab'), array_fill_keys(array_keys(self::FIELDS), 'ab')];
        // Deux octets par caractere : la borne compte des caracteres.
        yield 'Longest texts, with accents' => [$longest, $longest];
        // Les espaces autour ne sont pas enregistres : ils ne comptent pas.
        yield 'Longest texts, with spaces around' => [array_map(static fn (string $value): string => ' ' . $value . "\n", $longest), $longest];
        // Tenus par le serveur.
        yield 'What the customer does not choose' => [
            ['isDefault' => true, 'createdAt' => self::SEEDED_AT, 'ownerId' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f'],
            ['name' => 'Bureau', 'isDefault' => false],
        ];
    }

    public function testTheCompanyIsOptional(): void
    {
        foreach ([$this->add(['company' => null]), $this->send(Request::METHOD_POST, self::ADDRESSES, array_diff_key(self::PAYLOAD, ['company' => true]), 'user_member')] as [$code, $address]) {
            self::assertSame(Response::HTTP_CREATED, $code);
            self::assertArrayNotHasKey('company', $address);
        }
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedAdditions')]
    public function testARefusedAdditionStoresNothing(array $changes, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->stored('user_member');

        $this->fails(Request::METHOD_POST, self::ADDRESSES, $changes + self::PAYLOAD, 'user_member', $code, $detail, $language);

        self::assertSame($before, $this->stored('user_member'));
    }

    /**
     * Refusees a l'ajout comme a la modification.
     *
     * @return Generator<string, array{0: array<string, mixed>, 1: int, 2: string, 3?: string}>
     */
    public static function provideRefusedValues(): Generator
    {
        $invalid = Response::HTTP_UNPROCESSABLE_ENTITY;

        foreach (self::FIELDS as $field => [$label, $max]) {
            yield sprintf('%s too short', ucfirst($field)) => [[$field => 'a'], $invalid, sprintf('%s: The %s must be at least 2 characters long.', $field, $label)];
            yield sprintf('%s too short without its spaces', ucfirst($field)) => [[$field => ' a '], $invalid, sprintf('%s: The %s must be at least 2 characters long.', $field, $label)];
            yield sprintf('%s too long', ucfirst($field)) => [[$field => str_repeat('é', $max + 1)], $invalid, sprintf('%s: The %s must be at most %d characters long.', $field, $label, $max)];
            yield sprintf('%s is a number', ucfirst($field)) => [[$field => 75_001], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        }

        yield 'Name is a list' => [['name' => ['Bureau']], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];
        yield 'Every mistake at once, in French' => [
            array_fill_keys(array_keys(self::FIELDS), 'a'),
            $invalid,
            "name: Le nom de l'adresse doit contenir au moins 2 caractères.\nfirstname: Le prénom doit contenir au moins 2 caractères.\nlastname: Le nom doit contenir au moins 2 caractères.\ncompany: La société doit contenir au moins 2 caractères.\naddress: L'adresse doit contenir au moins 2 caractères.\nzip: Le code postal doit contenir au moins 2 caractères.\ncity: La ville doit contenir au moins 2 caractères.\ncountry: Le pays doit contenir au moins 2 caractères.\nphone: Le téléphone doit contenir au moins 2 caractères.",
            'fr',
        ];
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedAdditions(): Generator
    {
        foreach (array_keys(array_diff_key(self::FIELDS, ['company' => true])) as $field) {
            yield ucfirst($field) . ' null' => [[$field => null], Response::HTTP_BAD_REQUEST, self::MISFORMATTED];

            // Un seul message : un champ vide n'est pas aussi « trop court ».
            foreach (['empty' => '', 'made of spaces' => '   '] as $case => $value) {
                yield ucfirst($field) . ' ' . $case => [[$field => $value], Response::HTTP_UNPROCESSABLE_ENTITY, $field . ': This value should not be blank.'];
            }
        }

        yield 'Company made of spaces' => [['company' => '   '], Response::HTTP_UNPROCESSABLE_ENTITY, 'company: The company must be at least 2 characters long.'];
        yield 'An identifier is not chosen' => [['id' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f'], Response::HTTP_BAD_REQUEST, 'Update is not allowed for this operation.'];
    }

    public function testAnEmptyAdditionNamesEveryMissingField(): void
    {
        $missing = array_keys(array_diff_key(self::FIELDS, ['company' => true]));

        $this->fails(
            Request::METHOD_POST,
            self::ADDRESSES,
            [],
            'user_member',
            Response::HTTP_UNPROCESSABLE_ENTITY,
            implode("\n", array_map(static fn (string $field): string => $field . ': This value should not be blank.', $missing)),
        );
    }

    public function testACustomerHasAtMostFiveAddresses(): void
    {
        foreach (range(2, 5) as $number) {
            self::assertSame(Response::HTTP_CREATED, $this->add(['name' => 'Adresse ' . $number])[0]);
        }

        $before = $this->stored('user_member');
        $this->fails(Request::METHOD_POST, self::ADDRESSES, self::PAYLOAD, 'user_member', Response::HTTP_CONFLICT, 'A customer cannot have more than 5 addresses.');
        $this->fails(Request::METHOD_POST, self::ADDRESSES, self::PAYLOAD, 'user_member', Response::HTTP_CONFLICT, 'Un client ne peut pas avoir plus de 5 adresses.', 'fr');
        self::assertSame($before, $this->stored('user_member'));

        // La place d'un autre client n'est pas prise, et une adresse supprimee rend la sienne.
        self::assertSame(Response::HTTP_CREATED, $this->add(username: 'user_member_1')[0]);
        $this->send(Request::METHOD_DELETE, $this->path(), null, 'user_member');
        self::assertSame(Response::HTTP_CREATED, $this->add()[0]);
    }

    // ------------------------------------------------------------------ modification

    /**
     * Tout le reste est compare avant et apres : un champ oublie par la requete ne doit pas bouger, et un
     * champ envoye doit etre enregistre, pas seulement repondu.
     *
     * @param array<string, mixed> $patch
     * @param array<string, mixed> $expected
     */
    #[DataProvider('provideUpdates')]
    public function testAnUpdateChangesOnlyWhatItSends(array $patch, array $expected): void
    {
        $other = $this->add()[1];
        $before = $this->send(Request::METHOD_GET, $this->path(), null, 'user_member')[1];

        [$code, $after] = $this->send(Request::METHOD_PATCH, $this->path(), $patch, 'user_member');

        self::assertSame(Response::HTTP_OK, $code, $after['detail'] ?? '');
        self::assertGreaterThan($before['updatedAt'], $after['updatedAt']);
        self::assertSame($expected, array_diff_key(array_diff_assoc($after, $before), ['updatedAt' => true]));
        self::assertSame([$after, $other], $this->send(Request::METHOD_GET, self::ADDRESSES, null, 'user_member')[1]);
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideUpdates(): Generator
    {
        foreach (self::PAYLOAD as $field => $value) {
            // Le pays de l'adresse de depart est deja la France.
            $value = 'country' === $field ? 'Belgique' : $value;

            yield ucfirst($field) => [[$field => ' ' . $value . ' '], [$field => $value]];
        }

        yield 'Several fields' => [['zip' => '69001', 'city' => 'Lyon'], ['zip' => '69001', 'city' => 'Lyon']];
        // Le formulaire du site renvoie toute l'adresse, meme ce qui n'a pas change.
        yield 'The same values' => [['name' => CustomerTestDataSeeder::SEED_ADDRESS_LABEL, 'firstname' => 'John', 'lastname' => 'Doe', 'company' => 'Acme', 'address' => '1 rue de la Paix', 'zip' => '75000', 'city' => 'Paris', 'country' => 'France', 'phone' => '0102030405'], []];
        yield 'What the customer does not choose' => [['city' => 'Lyon', 'isDefault' => false, 'createdAt' => '2001-01-01T00:00:00+00:00'], ['city' => 'Lyon']];
    }

    /**
     * Merge Patch : un champ absent garde sa valeur, `null` l'efface.
     */
    public function testNullErasesTheCompany(): void
    {
        self::assertSame('Acme', $this->send(Request::METHOD_PATCH, $this->path(), ['city' => 'Lyon'], 'user_member')[1]['company']);
        self::assertArrayNotHasKey('company', $this->send(Request::METHOD_PATCH, $this->path(), ['company' => null], 'user_member')[1]);
        self::assertArrayNotHasKey('company', $this->send(Request::METHOD_GET, $this->path(), null, 'user_member')[1]);
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('provideRefusedValues')]
    #[DataProvider('provideRefusedUpdates')]
    public function testARefusedUpdateLeavesTheAddress(array $changes, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->stored('user_member');

        $this->fails(Request::METHOD_PATCH, $this->path(), $changes, 'user_member', $code, $detail, $language);

        self::assertSame($before, $this->stored('user_member'));
    }

    /**
     * @return Generator<string, array{array<string, mixed>, int, string}>
     */
    public static function provideRefusedUpdates(): Generator
    {
        foreach (self::FIELDS as $field => [$label]) {
            foreach (['empty' => '', 'made of spaces' => '   '] as $case => $value) {
                yield ucfirst($field) . ' ' . $case => [[$field => $value], Response::HTTP_UNPROCESSABLE_ENTITY, sprintf('%s: The %s must be at least 2 characters long.', $field, $label)];
            }
        }

        yield 'A good change beside a wrong one' => [['city' => 'Lyon', 'zip' => ''], Response::HTTP_UNPROCESSABLE_ENTITY, 'zip: The zipcode must be at least 2 characters long.'];
        yield 'Identifier of another address' => [
            ['id' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f', 'city' => 'Lyon'],
            Response::HTTP_BAD_REQUEST,
            'The iri "/api/shop/me/addresses/5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f" does not reference the correct resource.',
        ];
    }

    // ------------------------------------------------------------------ adresse par defaut

    public function testTheDefaultAddressIsChosen(): void
    {
        $this->add(['name' => 'Bureau']);
        $chosen = $this->add(['name' => 'Parents'])[1];
        $path = self::ADDRESSES . '/' . $chosen['id'];

        [$code, $address] = $this->send(Request::METHOD_POST, $path . '/default', null, 'user_member');

        self::assertSame(Response::HTTP_OK, $code);
        self::assertSame(['isDefault' => true, 'updatedAt' => $address['updatedAt']] + $chosen, ['isDefault' => $address['isDefault'], 'updatedAt' => $address['updatedAt']] + $address);
        self::assertSame([Response::HTTP_OK, $address], $this->send(Request::METHOD_GET, $path, null, 'user_member'));
        self::assertSame([CustomerTestDataSeeder::SEED_ADDRESS_LABEL => false, 'Bureau' => false, 'Parents' => true], $this->defaults('user_member'));
    }

    public function testChoosingTheDefaultAddressAgainChangesNothing(): void
    {
        $before = $this->stored('user_member');

        self::assertSame(Response::HTTP_OK, $this->send(Request::METHOD_POST, $this->path() . '/default', null, 'user_member')[0]);
        self::assertSame($before['updatedAt'], $this->stored('user_member')['updatedAt']);
        self::assertSame($before['addresses'], $this->stored('user_member')['addresses']);
    }

    // ------------------------------------------------------------------ suppression

    /**
     * Sans adresse par defaut, la livraison n'en proposerait aucune : la plus ancienne qui reste la
     * remplace.
     */
    public function testTheOldestAddressReplacesADeletedDefaultOne(): void
    {
        $this->give('user_member_1', ['Maison' => ['Paris', 'France', 9], 'Recente' => ['Paris', 'France', 8], 'Ancienne' => ['Paris', 'France', 7]]);

        self::assertSame([Response::HTTP_NO_CONTENT, []], $this->send(Request::METHOD_DELETE, $this->path('user_member_1'), null, 'user_member_1'));

        self::assertSame(['Recente' => false, 'Ancienne' => true], $this->defaults('user_member_1'));
    }

    public function testDeletingAnotherAddressKeepsTheDefaultOne(): void
    {
        $address = $this->add()[1];

        $this->send(Request::METHOD_DELETE, self::ADDRESSES . '/' . $address['id'], null, 'user_member');

        self::assertSame([CustomerTestDataSeeder::SEED_ADDRESS_LABEL => true], $this->defaults('user_member'));
    }

    public function testTheLastAddressIsDeletedOnce(): void
    {
        $path = $this->path();

        self::assertSame(Response::HTTP_NO_CONTENT, $this->send(Request::METHOD_DELETE, $path, null, 'user_member')[0]);
        $this->fails(Request::METHOD_DELETE, $path, null, 'user_member', Response::HTTP_NOT_FOUND, self::NOT_FOUND);
        $this->fails(Request::METHOD_GET, $path, null, 'user_member', Response::HTTP_NOT_FOUND, self::NOT_FOUND);
        self::assertSame([], $this->defaults('user_member'));
    }

    // ------------------------------------------------------------------ acces et forme des requetes

    /**
     * L'adresse d'un autre est introuvable, pas interdite : un 403 dirait qu'elle existe.
     *
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperationsOnAnAddress')]
    public function testTheAddressOfSomeoneElseIsNotFound(string $method, string $suffix, ?array $payload): void
    {
        $before = $this->stored('user_member');

        foreach (['user_member_1', 'user_admin'] as $username) {
            $this->fails($method, $this->path() . $suffix, $payload, $username, Response::HTTP_NOT_FOUND, self::NOT_FOUND);
        }

        self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, $this->path() . $suffix, $payload, null)[0]);
        self::assertSame($before, $this->stored('user_member'));
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperationsOnAnAddress')]
    public function testAnUnknownAddressIsNotFound(string $method, string $suffix, ?array $payload): void
    {
        $this->fails($method, self::UNKNOWN . $suffix, $payload, 'user_member', Response::HTTP_NOT_FOUND, self::NOT_FOUND);
        $this->fails($method, self::UNKNOWN . $suffix, $payload, 'user_member', Response::HTTP_NOT_FOUND, 'Adresse introuvable.', 'fr');

        self::assertSame(Response::HTTP_NOT_FOUND, $this->send($method, self::ADDRESSES . '/abc' . $suffix, $payload, 'user_member')[0]);
    }

    /**
     * Le compte vient de naitre et shop ne l'a pas encore appris : rien n'est cree en douce.
     *
     * @param array<string, mixed>|null $payload
     */
    #[DataProvider('provideOperationsOnAnAddress')]
    #[DataProvider('provideOperationsOnTheList')]
    public function testAnAccountWithoutCustomerHasNoAddress(string $method, ?string $suffix, ?array $payload): void
    {
        $this->customers()->deleteOne(['userAccountId' => $this->userIdOf('user_member_1')]);

        $this->fails($method, null === $suffix ? self::ADDRESSES : self::UNKNOWN . $suffix, $payload, 'user_member_1', Response::HTTP_NOT_FOUND, 'Customer not found.');

        self::assertSame(3, $this->customers()->countDocuments());
    }

    /**
     * @return Generator<string, array{string, string, array<string, mixed>|null}>
     */
    public static function provideOperationsOnAnAddress(): Generator
    {
        yield 'See' => [Request::METHOD_GET, '', null];
        yield 'Change' => [Request::METHOD_PATCH, '', ['city' => 'Lyon']];
        yield 'Delete' => [Request::METHOD_DELETE, '', null];
        yield 'Choose as default' => [Request::METHOD_POST, '/default', null];
    }

    /**
     * @return Generator<string, array{string, null, array<string, mixed>|null}>
     */
    public static function provideOperationsOnTheList(): Generator
    {
        yield 'List' => [Request::METHOD_GET, null, null];
        yield 'Add' => [Request::METHOD_POST, null, self::PAYLOAD];
    }

    public function testAVisitorHasNoAddress(): void
    {
        foreach (self::provideOperationsOnTheList() as [$method, , $payload]) {
            self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, self::ADDRESSES, $payload, null)[0], $method);
        }
    }

    #[TestWith([Request::METHOD_POST, false, 'application/json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, false, 'application/json', 'null', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, false, 'application/xml', '<a/>', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/merge-patch+json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/json', '{"city":"Lyon"}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PUT, true, 'application/json', '{"city":"Lyon"}', Response::HTTP_METHOD_NOT_ALLOWED])]
    public function testARequestInTheWrongFormIsRefused(string $method, bool $isItem, string $type, string $body, int $code): void
    {
        $before = $this->stored('user_member');

        $response = $this->request($method, $isItem ? $this->path() : self::ADDRESSES, [
            'auth_bearer' => $this->getToken('user_member'),
            'headers' => ['Content-Type' => $type],
            'body' => $body,
        ]);

        self::assertSame($code, $response?->getStatusCode());
        self::assertSame($before, $this->stored('user_member'));
    }

    // ------------------------------------------------------------------ aides

    /** La premiere adresse d'un client. */
    private function path(string $username = 'user_member'): string
    {
        return self::ADDRESSES . '/' . $this->firstId($username);
    }

    private function firstId(string $username): string
    {
        return $this->stored($username)['addresses'][0]['id'];
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array{int, array<string, mixed>}
     */
    private function add(array $changes = [], string $username = 'user_member'): array
    {
        return $this->send(Request::METHOD_POST, self::ADDRESSES, $changes + self::PAYLOAD, $username);
    }

    /**
     * @return array<string, bool> nom de chaque adresse, et si elle est celle par defaut
     */
    private function defaults(string $username): array
    {
        return array_column($this->send(Request::METHOD_GET, self::ADDRESSES, null, $username)[1], 'isDefault', 'name');
    }

    /**
     * Des adresses creees a des jours differents, ce que l'API ne permet pas.
     *
     * @param array<string, array{string, string, int}> $addresses nom => ville, pays, jour
     */
    private function give(string $username, array $addresses): void
    {
        $customers = self::getContainer()->get(CustomerRepositoryInterface::class);
        $transactional = self::getContainer()->get(TransactionalInterface::class);
        self::assertInstanceOf(CustomerRepositoryInterface::class, $customers);
        self::assertInstanceOf(TransactionalInterface::class, $transactional);

        $transactional->transactional(function () use ($customers, $username, $addresses): void {
            $customer = $customers->findByUserAccountId(UserAccountId::fromString($this->userIdOf($username)));
            self::assertInstanceOf(Customer::class, $customer);

            foreach ($addresses as $name => [$city, $country, $day]) {
                $customer->addAddress(
                    addressId: $customers->nextAddressIdentity(),
                    label: $name,
                    firstname: 'Zoé',
                    lastname: 'Max',
                    street: '4 rue Neuve',
                    zipCode: '69001',
                    city: $city,
                    country: $country,
                    phone: '0405060708',
                    now: new DateTimeImmutable(sprintf('2025-02-0%d', $day)),
                );
            }

            $customers->save($customer);
        });

        $this->getManager()->clear();
    }
}
