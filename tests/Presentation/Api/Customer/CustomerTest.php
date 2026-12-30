<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Customer;

use App\Domain\Customer\ValueObject\CustomerStatus;
use App\Tests\Presentation\Api\BaseTest;
use DateTimeImmutable;
use Generator;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ce qu'un administrateur fait des clients : les lister, en creer, les desactiver, les reactiver. Ce
 * qu'un client fait de ses adresses est dans `AddressTest`.
 */
final class CustomerTest extends BaseTest
{
    use CustomerTestDataTrait;

    private const string CUSTOMERS = self::URL_API . 'shop/customers';

    private const string ADDRESSES = self::URL_API . 'shop/me/addresses';

    private const string CART = self::URL_API . 'shop/me/cart';

    /** Un compte dont shop n'a jamais entendu parler. */
    private const string NEW_ACCOUNT = '0b0f4d2e-5d0c-4a52-9d6b-0d5e6d8b7a11';

    private const string UNKNOWN = self::CUSTOMERS . '/5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f';

    private const string MISFORMATTED = 'The input data is misformatted.';

    private const string SEEDED_AT = '2025-01-01T10:00:00+01:00';

    protected function seedTestData(): void
    {
        $this->seedCustomerTestData();
    }

    // ------------------------------------------------------------------ liste

    public function testTheListShowsTheCustomersWithoutTheirAddresses(): void
    {
        self::assertSame([[$this->shown('user_member')], '1', '1'], $this->listed(self::CUSTOMERS, ['userAccountId' => $this->userIdOf('user_member')], 'user_admin'));
    }

    /**
     * @param array<string, mixed> $query
     * @param list<string>         $expected
     */
    #[DataProvider('provideLists')]
    public function testTheCustomersAreListed(array $query, array $expected, string $total = '4', string $pages = '1'): void
    {
        $this->prepareTheList();

        self::assertSame([$expected, $total, $pages], $this->names($query));
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: list<string>, 2?: string, 3?: string}>
     */
    public static function provideLists(): Generator
    {
        $newest = ['user_moder', 'user_member_1', 'user_admin', 'user_member'];

        yield 'Newest first' => [[], $newest];
        yield 'First page' => [['itemsPerPage' => 3], ['user_moder', 'user_member_1', 'user_admin'], '4', '2'];
        yield 'Second page' => [['itemsPerPage' => 3, 'page' => 2], ['user_member'], '4', '2'];
        yield 'Beyond the last page' => [['page' => 9], []];

        foreach (['0', '-1', 'abc', '1.5', ''] as $value) {
            yield sprintf('Page and size "%s"', $value) => [['page' => $value, 'itemsPerPage' => $value], $newest];
        }

        yield 'Active' => [['status' => CustomerStatus::ACTIVE], ['user_moder', 'user_admin', 'user_member'], '3'];
        yield 'Disabled' => [['status' => CustomerStatus::DISABLED], ['user_member_1'], '1'];
        yield 'Status unknown' => [['status' => 3], [], '0', '0'];
        yield 'Status and page' => [['status' => CustomerStatus::ACTIVE, 'itemsPerPage' => 2, 'page' => 2], ['user_member'], '3', '2'];

        yield 'Oldest first' => [['order' => ['createdAt' => 'asc']], array_reverse($newest)];
        yield 'By status' => [['order' => ['status' => 'desc', 'createdAt' => 'asc']], ['user_member_1', 'user_member', 'user_admin', 'user_moder']];

        // Ce qui ne se lit pas est ignore : la liste revient entiere.
        yield 'Unreadable status' => [['status' => 'abc'], $newest];
        yield 'Unreadable account' => [['userAccountId' => "\xFF"], $newest];
        yield 'Filters given as lists' => [['status' => ['$gt' => 0], 'userAccountId' => ['$ne' => 'x']], $newest];
        yield 'Unknown filter' => [['accountDeleted' => 'true'], $newest];
        yield 'Unknown sort' => [['order' => ['username' => 'asc']], $newest];
        yield 'Unknown direction' => [['order' => ['createdAt' => 'up']], $newest];
    }

    public function testACustomerIsFoundByAccount(): void
    {
        $account = $this->userIdOf('user_moder');

        self::assertSame([['user_moder'], '1', '1'], $this->names(['userAccountId' => ' ' . $account . ' ']));
        self::assertSame([['user_moder'], '1', '1'], $this->names(['userAccountId' => strtoupper($account)]));
        self::assertSame([[], '0', '0'], $this->names(['userAccountId' => substr($account, 0, 8)]));
        self::assertSame([[], '0', '0'], $this->names(['userAccountId' => $account, 'status' => CustomerStatus::DISABLED]));
    }

    // ------------------------------------------------------------------ fiche

    public function testACustomerIsShownWithTheirAddresses(): void
    {
        $this->send(Request::METHOD_POST, self::ADDRESSES, ['name' => 'Bureau'] + self::address(), 'user_member');

        [$code, $customer] = $this->send(Request::METHOD_GET, $this->path('user_member'), null, 'user_admin');
        $addresses = $this->send(Request::METHOD_GET, self::ADDRESSES, null, 'user_member')[1];

        self::assertSame(Response::HTTP_OK, $code);
        self::assertGreaterThan(self::SEEDED_AT, $customer['updatedAt']);
        // La plus recente d'abord.
        self::assertSame(['Bureau', CustomerTestDataSeeder::SEED_ADDRESS_LABEL], array_column($customer['addresses'], 'name'));
        self::assertSame([
            'id' => $this->stored('user_member')['_id'],
            'userAccountId' => $this->userIdOf('user_member'),
            'status' => CustomerStatus::ACTIVE,
            'accountDeleted' => false,
            'nbAddress' => 2,
            'addresses' => array_reverse($addresses),
            'createdAt' => self::SEEDED_AT,
            'updatedAt' => $customer['updatedAt'],
        ], $customer);
    }

    public function testAnIdentifierInUpperCaseIsTheSame(): void
    {
        $path = self::CUSTOMERS . '/' . strtoupper((string) $this->stored('user_moder')['_id']);

        self::assertSame($this->userIdOf('user_moder'), $this->send(Request::METHOD_GET, $path, null, 'user_admin')[1]['userAccountId'] ?? null);
        self::assertSame(Response::HTTP_OK, $this->patchStatus($path, CustomerStatus::DISABLED)[0]);
        self::assertSame(CustomerStatus::DISABLED, $this->stored('user_moder')['status']);
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_GET, null])]
    #[TestWith([Request::METHOD_PATCH, ['status' => CustomerStatus::DISABLED]])]
    #[TestWith([Request::METHOD_PATCH, ['status' => CustomerStatus::ACTIVE]])]
    public function testAnUnknownCustomerIsNotFound(string $method, ?array $payload): void
    {
        $this->fails($method, self::UNKNOWN, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Customer not found.');
        $this->fails($method, self::UNKNOWN, $payload, 'user_admin', Response::HTTP_NOT_FOUND, 'Client introuvable.', 'fr');

        self::assertSame(Response::HTTP_NOT_FOUND, $this->send($method, self::CUSTOMERS . '/abc', $payload, 'user_admin')[0]);
    }

    // ------------------------------------------------------------------ creation

    public function testACustomerIsCreated(): void
    {
        [$code, $customer] = $this->send(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => self::NEW_ACCOUNT], 'user_admin');

        self::assertSame(Response::HTTP_CREATED, $code);
        self::assertGreaterThan(self::SEEDED_AT, $customer['createdAt']);
        self::assertSame([
            'id' => $customer['id'],
            'userAccountId' => self::NEW_ACCOUNT,
            'status' => CustomerStatus::ACTIVE,
            'accountDeleted' => false,
            'nbAddress' => 0,
            'addresses' => [],
            'createdAt' => $customer['createdAt'],
            'updatedAt' => $customer['createdAt'],
        ], $customer);
        self::assertSame([Response::HTTP_OK, $customer], $this->send(Request::METHOD_GET, self::CUSTOMERS . '/' . $customer['id'], null, 'user_admin'));
    }

    /**
     * L'annonce du compte s'est perdue, ou n'est pas encore arrivee : l'administrateur cree le client a
     * sa place, et la personne retrouve sa boutique.
     */
    public function testAPersonWhoseCustomerIsCreatedCanUseTheShop(): void
    {
        $this->customers()->deleteOne(['userAccountId' => $this->userIdOf('user_member_1')]);
        $this->fails(Request::METHOD_GET, self::ADDRESSES, null, 'user_member_1', Response::HTTP_NOT_FOUND, 'Client introuvable.', 'fr');

        $this->send(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => $this->userIdOf('user_member_1')], 'user_admin');

        self::assertSame([Response::HTTP_OK, []], $this->send(Request::METHOD_GET, self::ADDRESSES, null, 'user_member_1'));
    }

    /**
     * L'identifiant est range en minuscules : le compte serait sinon introuvable, et aurait deux clients.
     */
    public function testAnAccountInUpperCaseIsTheSame(): void
    {
        [$code, $customer] = $this->send(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => strtoupper(self::NEW_ACCOUNT)], 'user_admin');

        self::assertSame([Response::HTTP_CREATED, self::NEW_ACCOUNT], [$code, $customer['userAccountId'] ?? null]);
        $this->fails(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => self::NEW_ACCOUNT], 'user_admin', Response::HTTP_CONFLICT, 'Customer already exists for this user account.');
    }

    public function testTheAdministratorChoosesOnlyTheAccount(): void
    {
        $payload = ['userAccountId' => self::NEW_ACCOUNT, 'status' => CustomerStatus::DISABLED, 'accountDeleted' => true, 'nbAddress' => 4, 'createdAt' => self::SEEDED_AT];

        [$code, $customer] = $this->send(Request::METHOD_POST, self::CUSTOMERS, $payload, 'user_admin');

        self::assertSame([Response::HTTP_CREATED, CustomerStatus::ACTIVE, false, 0], [$code, $customer['status'], $customer['accountDeleted'], $customer['nbAddress']]);
        self::assertGreaterThan(self::SEEDED_AT, $customer['createdAt']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('provideRefusedCreations')]
    public function testARefusedCreationStoresNothing(array $payload, int $code, string $detail, string $language = 'en'): void
    {
        $this->fails(Request::METHOD_POST, self::CUSTOMERS, $payload, 'user_admin', $code, $detail, $language);

        self::assertSame(4, $this->customers()->countDocuments());
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: int, 2: string, 3?: string}>
     */
    public static function provideRefusedCreations(): Generator
    {
        $invalid = [Response::HTTP_UNPROCESSABLE_ENTITY, 'userAccountId: This value is not a valid UUID.'];
        $unreadable = [Response::HTTP_BAD_REQUEST, self::MISFORMATTED];

        yield 'Nothing' => [[], Response::HTTP_UNPROCESSABLE_ENTITY, 'userAccountId: This value should not be blank.'];
        yield 'Nothing, in French' => [[], Response::HTTP_UNPROCESSABLE_ENTITY, 'userAccountId: Cette valeur ne doit pas être vide.', 'fr'];
        yield 'Empty' => [['userAccountId' => ''], Response::HTTP_UNPROCESSABLE_ENTITY, 'userAccountId: This value should not be blank.'];
        yield 'Not an identifier' => [['userAccountId' => 'abc'], ...$invalid];
        yield 'Without its hyphens' => [['userAccountId' => str_replace('-', '', self::NEW_ACCOUNT)], ...$invalid];
        yield 'Version that no service creates' => [['userAccountId' => '01890a5d-ac96-774b-bcce-b302099a8057'], ...$invalid];
        yield 'Null' => [['userAccountId' => null], ...$unreadable];
        yield 'Number' => [['userAccountId' => 12], ...$unreadable];
        yield 'List' => [['userAccountId' => [self::NEW_ACCOUNT]], ...$unreadable];
        yield 'An identifier is not chosen' => [['userAccountId' => self::NEW_ACCOUNT, 'id' => self::NEW_ACCOUNT], Response::HTTP_BAD_REQUEST, 'Update is not allowed for this operation.'];
    }

    #[TestWith(['user_member'])]
    #[TestWith(['user_member', ['status' => CustomerStatus::DISABLED]])]
    #[TestWith(['user_member', ['status' => CustomerStatus::DISABLED, 'accountDeleted' => true]])]
    public function testAnAccountHasOnlyOneCustomer(string $username, array $values = ['status' => CustomerStatus::ACTIVE]): void
    {
        $this->change($username, $values);
        $before = $this->stored($username);

        $this->fails(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => $this->userIdOf($username)], 'user_admin', Response::HTTP_CONFLICT, 'Un client existe déjà pour ce compte.', 'fr');

        self::assertSame($before, $this->stored($username));
        self::assertSame(4, $this->customers()->countDocuments());
    }

    /**
     * Un double clic : la premiere creation n'est pas encore validee quand la seconde arrive.
     */
    public function testTwoCreationsAtOnceDoNotFailTheServer(): void
    {
        $session = $this->getManager()->getClient()->startSession();
        $session->startTransaction();
        $this->customers()->insertOne(['_id' => self::NEW_ACCOUNT, 'userAccountId' => self::NEW_ACCOUNT], ['session' => $session]);

        $this->fails(Request::METHOD_POST, self::CUSTOMERS, ['userAccountId' => self::NEW_ACCOUNT], 'user_admin', Response::HTTP_CONFLICT, 'La ressource a été modifiée entre-temps, veuillez réessayer.', 'fr');

        $session->abortTransaction();
        self::assertSame(4, $this->customers()->countDocuments());
    }

    // ------------------------------------------------------------------ desactivation

    public function testACustomerIsDisabledThenReactivated(): void
    {
        foreach ([CustomerStatus::DISABLED, CustomerStatus::ACTIVE] as $status) {
            $before = $this->stored('user_member');

            [$code, $customer] = $this->patchStatus($this->path('user_member'), $status);

            self::assertSame([Response::HTTP_OK, $status, false], [$code, $customer['status'] ?? null, $customer['accountDeleted'] ?? null]);
            self::assertSame([1, CustomerTestDataSeeder::SEED_ADDRESS_LABEL], [$customer['nbAddress'], $customer['addresses'][0]['name'] ?? null]);
            self::assertSame($customer, $this->send(Request::METHOD_GET, $this->path('user_member'), null, 'user_admin')[1]);
            // Rien d'autre ne bouge : ni son compte, ni ses adresses.
            self::assertSame(['status', 'updatedAt', 'version'], array_keys(array_filter(
                $this->stored('user_member'),
                static fn (mixed $value, string $field): bool => $value !== $before[$field],
                ARRAY_FILTER_USE_BOTH,
            )));
        }
    }

    #[TestWith([CustomerStatus::ACTIVE])]
    #[TestWith([CustomerStatus::DISABLED])]
    public function testTheSameStatusTwiceChangesNothing(int $status): void
    {
        $this->change('user_member', ['status' => $status]);
        $before = $this->stored('user_member');

        [$code, $customer] = $this->patchStatus($this->path('user_member'), $status);

        self::assertSame([Response::HTTP_OK, $status, 1], [$code, $customer['status'] ?? null, $customer['nbAddress'] ?? null]);
        self::assertSame($before['updatedAt'], $this->stored('user_member')['updatedAt']);
    }

    /**
     * Le formulaire de l'admin peut renvoyer tout le client : seul le statut compte.
     */
    public function testOnlyTheStatusIsChanged(): void
    {
        $customer = $this->send(Request::METHOD_GET, $this->path('user_member'), null, 'user_admin')[1];

        [$code] = $this->send(Request::METHOD_PATCH, $this->path('user_member'), ['status' => CustomerStatus::DISABLED, 'userAccountId' => self::NEW_ACCOUNT, 'accountDeleted' => true, 'addresses' => []] + $customer, 'user_admin');

        self::assertSame(Response::HTTP_OK, $code);
        $stored = $this->stored('user_member');
        self::assertSame([CustomerStatus::DISABLED, false, 1], [$stored['status'], $stored['accountDeleted'], count($stored['addresses'])]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('provideRefusedUpdates')]
    public function testARefusedUpdateLeavesTheCustomer(array $payload, int $code, string $detail, string $language = 'en'): void
    {
        $before = $this->stored('user_member');

        $this->fails(Request::METHOD_PATCH, $this->path('user_member'), $payload, 'user_admin', $code, $detail, $language);

        self::assertSame($before, $this->stored('user_member'));
    }

    /**
     * @return Generator<string, array{0: array<string, mixed>, 1: int, 2: string, 3?: string}>
     */
    public static function provideRefusedUpdates(): Generator
    {
        $invalid = [Response::HTTP_UNPROCESSABLE_ENTITY, 'status: The status must be 1 (active) or 2 (disabled).'];
        $unreadable = [Response::HTTP_BAD_REQUEST, self::MISFORMATTED];

        yield 'Nothing' => [[], Response::HTTP_UNPROCESSABLE_ENTITY, 'status: This value should not be null.'];
        yield 'Null' => [['status' => null], Response::HTTP_UNPROCESSABLE_ENTITY, 'status: Cette valeur ne doit pas être nulle.', 'fr'];
        yield 'Unknown' => [['status' => 3], ...$invalid];
        yield 'Zero' => [['status' => 0], ...$invalid];
        yield 'Unknown, in French' => [['status' => 3], Response::HTTP_UNPROCESSABLE_ENTITY, 'status: Le statut doit être 1 (actif) ou 2 (désactivé).', 'fr'];
        yield 'Text' => [['status' => '2'], ...$unreadable];
        yield 'Boolean' => [['status' => true], ...$unreadable];
        yield 'Decimal number' => [['status' => 1.5], ...$unreadable];
        yield 'Identifier of another customer' => [
            ['id' => '5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f', 'status' => CustomerStatus::DISABLED],
            Response::HTTP_BAD_REQUEST,
            'The iri "/api/shop/customers/5f0c8a4e-2b1d-4c3a-9e7f-1a2b3c4d5e6f" does not reference the correct resource.',
        ];
    }

    public function testACustomerWhoseAccountIsDeletedStaysDisabled(): void
    {
        $this->change('user_member', ['status' => CustomerStatus::DISABLED, 'accountDeleted' => true]);
        $before = $this->stored('user_member');

        $this->fails(
            Request::METHOD_PATCH,
            $this->path('user_member'),
            ['status' => CustomerStatus::ACTIVE],
            'user_admin',
            Response::HTTP_CONFLICT,
            'Le compte de ce client a été supprimé : il ne peut plus être réactivé.',
            'fr',
        );
        self::assertSame($before, $this->stored('user_member'));

        [$code, $customer] = $this->patchStatus($this->path('user_member'), CustomerStatus::DISABLED);
        self::assertSame([Response::HTTP_OK, true], [$code, $customer['accountDeleted'] ?? null]);
    }

    /**
     * Lecture comme ecriture, panier comme adresses. Le message est celui de la regle, pas un « Access
     * Denied ».
     *
     * Ce scenario prouve la regle de bout en bout, **pas** l'invalidation du cache : en test, le cache
     * de queries est un tableau par processus et le noyau reboote entre deux requetes, donc rien n'y
     * survit. La purge de `customer-of-user-{id}` est garantie par `DomainEventCacheTagsTest`.
     */
    #[DataProvider('provideOperationsOfTheCustomer')]
    public function testADisabledCustomerLosesTheirShopAndGetsItBack(string $method, string $path, ?array $payload, int $expected): void
    {
        $path = str_replace('{id}', (string) $this->stored('user_member')['addresses'][0]['id'], $path);
        $this->patchStatus($this->path('user_member'), CustomerStatus::DISABLED);
        $before = $this->stored('user_member');

        $this->fails($method, $path, $payload, 'user_member', Response::HTTP_FORBIDDEN, 'Customer is disabled.');
        $this->fails($method, $path, $payload, 'user_member', Response::HTTP_FORBIDDEN, 'Ce client est désactivé.', 'fr');
        self::assertSame($before, $this->stored('user_member'));

        $this->patchStatus($this->path('user_member'), CustomerStatus::ACTIVE);
        self::assertSame($expected, $this->send($method, $path, $payload, 'user_member')[0]);
    }

    /**
     * @return Generator<string, array{string, string, array<string, mixed>|null, int}>
     */
    public static function provideOperationsOfTheCustomer(): Generator
    {
        yield 'See the cart' => [Request::METHOD_GET, self::CART, null, Response::HTTP_OK];
        yield 'Empty the cart' => [Request::METHOD_DELETE, self::CART, null, Response::HTTP_NO_CONTENT];
        yield 'List the addresses' => [Request::METHOD_GET, self::ADDRESSES, null, Response::HTTP_OK];
        yield 'See an address' => [Request::METHOD_GET, self::ADDRESSES . '/{id}', null, Response::HTTP_OK];
        yield 'Add an address' => [Request::METHOD_POST, self::ADDRESSES, self::address(), Response::HTTP_CREATED];
        yield 'Change an address' => [Request::METHOD_PATCH, self::ADDRESSES . '/{id}', ['city' => 'Lyon'], Response::HTTP_OK];
        yield 'Choose the default address' => [Request::METHOD_POST, self::ADDRESSES . '/{id}/default', null, Response::HTTP_OK];
        yield 'Delete an address' => [Request::METHOD_DELETE, self::ADDRESSES . '/{id}', null, Response::HTTP_NO_CONTENT];
    }

    /**
     * Un client desactive retrouve tout a son retour ; un compte supprime ne revient pas, et ne laisse
     * ni nom, ni adresse, ni telephone.
     */
    #[TestWith([CustomerStatus::ACTIVE])]
    #[TestWith([CustomerStatus::DISABLED])]
    public function testADeletedAccountLeavesNoAddress(int $status): void
    {
        $this->change('user_member', ['status' => $status]);
        $before = $this->stored('user_member');
        $other = $this->stored('user_moder');
        self::assertCount(1, $before['addresses']);

        $this->deleteAccount('user_member');

        $customer = $this->send(Request::METHOD_GET, $this->path('user_member'), null, 'user_admin')[1];
        self::assertSame(
            [$before['_id'], CustomerStatus::DISABLED, true, 0, []],
            [$customer['id'], $customer['status'], $customer['accountDeleted'], $customer['nbAddress'], $customer['addresses']],
        );
        self::assertSame([], $this->stored('user_member')['addresses'] ?? []);
        self::assertSame($other, $this->stored('user_moder'));
    }

    // ------------------------------------------------------------------ droits et forme des requetes

    /**
     * @param array<string, mixed>|null $payload
     */
    #[TestWith([Request::METHOD_GET, false, null])]
    #[TestWith([Request::METHOD_POST, false, ['userAccountId' => self::NEW_ACCOUNT]])]
    #[TestWith([Request::METHOD_GET, true, null])]
    #[TestWith([Request::METHOD_PATCH, true, ['status' => CustomerStatus::DISABLED]])]
    public function testOnlyAnAdministratorManagesTheCustomers(string $method, bool $isOwn, ?array $payload): void
    {
        $before = $this->stored('user_member');

        self::assertSame(Response::HTTP_UNAUTHORIZED, $this->send($method, $isOwn ? $this->path('user_member') : self::CUSTOMERS, $payload, null)[0]);

        // Meme sur son propre client.
        foreach (['user_member', 'user_moder'] as $username) {
            self::assertSame(Response::HTTP_FORBIDDEN, $this->send($method, $isOwn ? $this->path($username) : self::CUSTOMERS, $payload, $username)[0], $username);
        }

        self::assertSame($before, $this->stored('user_member'));
        self::assertSame(4, $this->customers()->countDocuments());
    }

    #[TestWith([Request::METHOD_POST, false, 'application/json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_POST, false, 'application/xml', '<a/>', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/merge-patch+json', '{', Response::HTTP_BAD_REQUEST])]
    #[TestWith([Request::METHOD_PATCH, true, 'application/json', '{"status":2}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE])]
    #[TestWith([Request::METHOD_PUT, true, 'application/json', '{"status":2}', Response::HTTP_METHOD_NOT_ALLOWED])]
    // Un client ne se supprime pas : il porte des commandes.
    #[TestWith([Request::METHOD_DELETE, true, 'application/json', '', Response::HTTP_METHOD_NOT_ALLOWED])]
    public function testARequestInTheWrongFormIsRefused(string $method, bool $isItem, string $type, string $body, int $code): void
    {
        $before = $this->stored('user_member');

        $response = $this->request($method, $isItem ? $this->path('user_member') : self::CUSTOMERS, [
            'auth_bearer' => $this->getToken('user_admin'),
            'headers' => ['Content-Type' => $type],
            'body' => $body,
        ]);

        self::assertSame($code, $response?->getStatusCode());
        self::assertSame($before, $this->stored('user_member'));
    }

    // ------------------------------------------------------------------ aides

    private function path(string $username): string
    {
        return self::CUSTOMERS . '/' . $this->stored($username)['_id'];
    }

    /**
     * @return array<string, mixed> un client de la liste
     */
    private function shown(string $username): array
    {
        return [
            'id' => $this->stored($username)['_id'],
            'userAccountId' => $this->userIdOf($username),
            'status' => CustomerStatus::ACTIVE,
            'accountDeleted' => false,
            'createdAt' => self::SEEDED_AT,
        ];
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array{list<string|false>, string, string} les utilisateurs de la page, le nombre de clients, de pages
     */
    private function names(array $query): array
    {
        $usernames = [];
        foreach (['user_admin', 'user_moder', 'user_member', 'user_member_1'] as $username) {
            $usernames[$this->userIdOf($username)] = $username;
        }

        [$customers, $total, $pages] = $this->listed(self::CUSTOMERS, $query, 'user_admin');

        return [array_map(static fn (array $customer): string => $usernames[$customer['userAccountId']], $customers), $total, $pages];
    }

    /** Quatre dates differentes, et un client desactive. */
    private function prepareTheList(): void
    {
        foreach (['user_member' => 1, 'user_admin' => 2, 'user_member_1' => 3, 'user_moder' => 4] as $username => $day) {
            $this->change($username, ['createdAt' => new UTCDateTime(new DateTimeImmutable(sprintf('2025-02-0%d', $day)))]);
        }

        $this->change('user_member_1', ['status' => CustomerStatus::DISABLED]);
    }

    /**
     * @return array{int, array<mixed>}
     */
    private function patchStatus(string $path, int $status): array
    {
        return $this->send(Request::METHOD_PATCH, $path, ['status' => $status], 'user_admin');
    }

    /**
     * @return array<string, string>
     */
    private static function address(): array
    {
        return ['name' => 'Bureau', 'firstname' => 'Zoé', 'lastname' => 'Max', 'address' => '4 rue Neuve', 'zip' => '69001', 'city' => 'Lyon', 'country' => 'France', 'phone' => '0405060708'];
    }
}
