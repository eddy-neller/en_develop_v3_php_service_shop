<?php

declare(strict_types=1);

namespace App\Tests\Application\Unit\Customer\UseCase\Command;

use App\Application\Customer\Port\CustomerRepositoryInterface;
use App\Application\Customer\UseCase\Command\ActivateCustomer\ActivateCustomerCommand;
use App\Application\Customer\UseCase\Command\ActivateCustomer\ActivateCustomerCommandHandler;
use App\Application\Shared\Port\ClockInterface;
use App\Application\Shared\Port\DomainEventBusInterface;
use App\Application\Shared\Port\TransactionalInterface;
use App\Domain\Customer\Event\Customer\CustomerActivatedEvent;
use App\Domain\Customer\Exception\CustomerAccountDeletedException;
use App\Domain\Customer\Exception\CustomerNotFoundException;
use App\Domain\Customer\Model\Customer;
use App\Domain\Customer\ValueObject\CustomerId;
use App\Domain\Customer\ValueObject\CustomerStatus;
use App\Domain\Customer\ValueObject\UserAccountId;
use App\Domain\SharedKernel\Event\DomainEventInterface;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ActivateCustomerTest extends TestCase
{
    private const string CUSTOMER_ID = '550e8400-e29b-41d4-a716-446655440010';

    private const string ACCOUNT_ID = '550e8400-e29b-41d4-a716-446655440011';

    private CustomerRepositoryInterface&MockObject $repository;

    /** @var list<DomainEventInterface> */
    private array $publishedEvents = [];

    private ActivateCustomerCommandHandler $handler;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(CustomerRepositoryInterface::class);
        $this->publishedEvents = [];

        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new DateTimeImmutable('2025-02-01 10:00:00'));

        $transactional = $this->createStub(TransactionalInterface::class);
        $transactional->method('transactional')
            ->willReturnCallback(static fn (callable $callback) => $callback());

        $eventBus = $this->createStub(DomainEventBusInterface::class);
        $eventBus->method('publishAll')->willReturnCallback(function (array $events): void {
            $this->publishedEvents = [...$this->publishedEvents, ...$events];
        });

        $this->handler = new ActivateCustomerCommandHandler($this->repository, $clock, $transactional, $eventBus);
    }

    public function testHandleReactivatesTheCustomerAndPublishesTheEvent(): void
    {
        $customer = $this->aDisabledCustomer();
        $this->repository->expects($this->once())->method('findById')->willReturn($customer);
        $this->repository->expects($this->once())->method('save')->with($customer);

        $item = $this->handler->handle(new ActivateCustomerCommand(self::CUSTOMER_ID));

        self::assertSame(self::CUSTOMER_ID, $item->id);
        self::assertSame(CustomerStatus::ACTIVE, $item->status);
        self::assertCount(1, $this->publishedEvents);
        self::assertInstanceOf(CustomerActivatedEvent::class, $this->publishedEvents[0]);
    }

    public function testHandleRefusesACustomerWhoseAccountWasDeleted(): void
    {
        $customer = $this->aDisabledCustomer();
        $customer->markAccountDeleted(new DateTimeImmutable('2025-01-20 10:00:00'));
        $this->repository->expects($this->once())->method('findById')->willReturn($customer);
        $this->repository->expects($this->never())->method('save');

        $this->expectException(CustomerAccountDeletedException::class);

        $this->handler->handle(new ActivateCustomerCommand(self::CUSTOMER_ID));
    }

    public function testHandleRejectsAnUnknownCustomer(): void
    {
        $this->repository->expects($this->once())->method('findById')->willReturn(null);
        $this->repository->expects($this->never())->method('save');

        $this->expectException(CustomerNotFoundException::class);

        $this->handler->handle(new ActivateCustomerCommand(self::CUSTOMER_ID));
    }

    private function aDisabledCustomer(): Customer
    {
        $customer = Customer::create(
            CustomerId::fromString(self::CUSTOMER_ID),
            new DateTimeImmutable('2025-01-01 10:00:00'),
            UserAccountId::fromString(self::ACCOUNT_ID),
        );
        $customer->disable(new DateTimeImmutable('2025-01-15 10:00:00'));
        $customer->clearDomainEvents();

        return $customer;
    }
}
