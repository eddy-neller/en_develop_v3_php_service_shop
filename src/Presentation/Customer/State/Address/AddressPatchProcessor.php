<?php

declare(strict_types=1);

namespace App\Presentation\Customer\State\Address;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\Customer\UseCase\Command\UpdateAddress\UpdateAddressCommand;
use App\Application\Shared\CQRS\Command\CommandBusInterface;
use App\Presentation\Customer\ApiResource\AddressResource;
use App\Presentation\Customer\Dto\AddressPatchInput;
use App\Presentation\Customer\Presenter\AddressResourcePresenter;
use App\Presentation\Shared\State\CurrentCustomerResolver;
use App\Presentation\Shared\State\PresentationErrorCode;
use LogicException;
use ReflectionProperty;

final readonly class AddressPatchProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private CurrentCustomerResolver $customerResolver,
        private AddressResourcePresenter $presenter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AddressResource
    {
        if (!$data instanceof AddressPatchInput) {
            throw new LogicException(PresentationErrorCode::INVALID_INPUT->value);
        }

        $addressId = $uriVariables['id'] ?? null;

        if (!is_string($addressId) || '' === $addressId) {
            throw new LogicException(PresentationErrorCode::INVALID_INPUT->value);
        }

        $companyProvided = (new ReflectionProperty($data, 'company'))->isInitialized($data);

        $command = new UpdateAddressCommand(
            addressId: $addressId,
            ownerId: $this->customerResolver->resolve(),
            label: $data->name,
            firstname: $data->firstname,
            lastname: $data->lastname,
            company: $companyProvided ? $data->company : null,
            street: $data->address,
            zipCode: $data->zip,
            city: $data->city,
            country: $data->country,
            phone: $data->phone,
            companyProvided: $companyProvided,
        );

        $output = $this->commandBus->dispatch($command);

        return $this->presenter->toResource($output);
    }
}
