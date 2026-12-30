<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Api\Customer;

use App\Application\Customer\Port\CustomerRepositoryInterface;
use App\Application\Customer\UseCase\Command\DisableCustomerForAccount\DisableCustomerForAccountCommand;
use App\Application\Shared\CQRS\Command\CommandBusInterface;
use App\Application\Shared\Port\TransactionalInterface;
use App\Infrastructure\Persistence\Mongo\Customer\CustomerDocument;
use MongoDB\Collection;
use RuntimeException;

trait CustomerTestDataTrait
{
    protected function seedCustomerTestData(): void
    {
        $container = static::getContainer();
        $customers = $container->get(CustomerRepositoryInterface::class);
        $transactional = $container->get(TransactionalInterface::class);

        if (
            !$customers instanceof CustomerRepositoryInterface
            || !$transactional instanceof TransactionalInterface
        ) {
            throw new RuntimeException('Customer test data services not found.');
        }

        (new CustomerTestDataSeeder($customers, $transactional))->seed([
            $this->userAdmin => $this->userIdOf($this->userAdmin),
            $this->userModer => $this->userIdOf($this->userModer),
            $this->userMember => $this->userIdOf($this->userMember),
            'user_member_1' => $this->userIdOf('user_member_1'),
        ]);
        $this->getManager()->clear();
    }

    /**
     * Le document tel qu'il est en base, adresses comprises.
     *
     * @return array<string, mixed>
     */
    protected function stored(string $username): array
    {
        $customer = $this->customers()->findOne(
            ['userAccountId' => $this->userIdOf($username)],
            ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']],
        );
        self::assertIsArray($customer);

        // Les dates de MongoDB en texte : deux objets egaux ne sont pas identiques.
        return json_decode(json_encode($customer, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function change(string $username, array $values): void
    {
        $this->customers()->updateOne(['userAccountId' => $this->userIdOf($username)], ['$set' => $values]);
        $this->getManager()->clear();
    }

    /**
     * Ce que declenche `identity.user.deleted`, sans passer par le bus.
     */
    protected function deleteAccount(string $username): void
    {
        $commandBus = static::getContainer()->get(CommandBusInterface::class);
        self::assertInstanceOf(CommandBusInterface::class, $commandBus);

        $commandBus->dispatch(new DisableCustomerForAccountCommand($this->userIdOf($username)));
        $this->getManager()->clear();
    }

    protected function customers(): Collection
    {
        return $this->getManager()->getDocumentCollection(CustomerDocument::class);
    }
}
