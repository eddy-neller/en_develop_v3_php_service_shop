<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Unit\ApiPlatform\JsonSchema;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactory;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ApiResource\Error;
use App\Infrastructure\ApiPlatform\JsonSchema\AutoGroupSchemaFactory;
use App\Infrastructure\ApiPlatform\Serializer\ContextBuilder\AutoGroup;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AutoGroupSchemaFactoryTest extends TestCase
{
    private const string RESOURCE = 'App\\Presentation\\BookResource';

    #[DataProvider('provideOperations')]
    public function testResponseIsDescribedWithTheGroupsOfItsOperation(Operation $operation, string $shape): void
    {
        $context = $this->contextOf(self::RESOURCE, $operation);

        self::assertSame(AutoGroup::groupsOf($operation, true), $context['groups'] ?? null);
        self::assertSame($shape, $context[SchemaFactory::OPENAPI_DEFINITION_NAME] ?? null);
    }

    /**
     * @return iterable<string, array{Operation, string}>
     */
    public static function provideOperations(): iterable
    {
        yield 'one' => [new Get(shortName: 'Book', name: 'books-get'), 'item'];
        yield 'list' => [new GetCollection(shortName: 'Book', name: 'books-col'), 'col'];
    }

    public function testNestedResourceIsNamedAfterItsParent(): void
    {
        $parent = $this->contextOf(self::RESOURCE, new Get(shortName: 'Book', name: 'books-get'));
        $nested = $this->contextOf('App\\Presentation\\AuthorResource', context: $parent);

        self::assertSame('Book.item', $nested[SchemaFactory::OPENAPI_DEFINITION_NAME] ?? null);
        self::assertSame($parent['groups'] ?? null, $nested['groups'] ?? null);
    }

    public function testInputsAndForeignResourcesAreLeftAlone(): void
    {
        $operation = new Get(shortName: 'Book', name: 'books-get');

        self::assertNull($this->contextOf(self::RESOURCE, $operation, type: Schema::TYPE_INPUT));
        self::assertNull($this->contextOf(Error::class, $operation));
    }

    /**
     * The serializer context handed over to API Platform.
     *
     * @param array<string, mixed>|null $context
     *
     * @return array<string, mixed>|null
     */
    private function contextOf(string $className, ?Operation $operation = null, string $type = Schema::TYPE_OUTPUT, ?array $context = null): ?array
    {
        $received = null;
        $decorated = $this->createStub(SchemaFactoryInterface::class);
        $decorated->method('buildSchema')->willReturnCallback(
            static function (string $className, string $format, string $type, ?Operation $operation, ?Schema $schema, ?array $serializerContext) use (&$received): Schema {
                $received = $serializerContext;

                return new Schema();
            },
        );

        new AutoGroupSchemaFactory($decorated)->buildSchema($className, 'json', $type, $operation, null, $context);

        return $received;
    }
}
