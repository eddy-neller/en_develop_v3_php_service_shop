<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Unit\ApiPlatform\JsonSchema;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use App\Infrastructure\ApiPlatform\JsonSchema\PhpDocPropertyMetadataFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhpDocPropertyMetadataFactoryTest extends TestCase
{
    /** @var array{name: string, count: int, price: float, open: bool, at: DateTimeImmutable, note?: string|null} */
    public array $shape;

    /** @var list<array{id: string}>|null */
    public ?array $shapes = null;

    /** @var list<string> */
    public array $names = [];

    public string $title = '';

    public ?string $subtitle = null;

    public function testArrayShapeIsDescribedFieldByField(): void
    {
        self::assertEquals([
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'count' => ['type' => 'integer'],
                'price' => ['type' => 'number'],
                'open' => ['type' => 'boolean'],
                'at' => ['type' => 'string', 'format' => 'date-time'],
                'note' => ['type' => ['string', 'null']],
            ],
            'required' => ['at', 'count', 'name', 'open', 'price'],
            'additionalProperties' => false,
        ], $this->metadata('shape')->getSchema());
    }

    public function testNullableListOfShapesIsDescribed(): void
    {
        self::assertSame([
            'type' => ['array', 'null'],
            'items' => [
                'type' => 'object',
                'properties' => ['id' => ['type' => 'string']],
                'required' => ['id'],
                'additionalProperties' => false,
            ],
        ], $this->metadata('shapes')->getSchema());
    }

    public function testListWithoutShapeOnlyGetsItsDocumentedType(): void
    {
        $metadata = $this->metadata('names');

        self::assertNull($metadata->getSchema());
        self::assertSame('list<string>', (string) $metadata->getNativeType());
    }

    #[DataProvider('provideRequired')]
    public function testOnlyWhatIsAlwaysSentIsRequired(string $property, ApiProperty $inner, bool $required): void
    {
        self::assertSame($required, $this->metadata($property, $inner)->isRequired());
    }

    /**
     * @return iterable<string, array{string, ApiProperty, bool}>
     */
    public static function provideRequired(): iterable
    {
        yield 'never null' => ['title', new ApiProperty(), true];
        yield 'nullable, skipped when null' => ['subtitle', new ApiProperty(), false];
        yield 'hidden from some users' => ['title', new ApiProperty(security: "is_granted('ROLE_ADMIN')"), false];
    }

    /**
     * The serializer reads the same metadata at runtime: it must not see any of this.
     */
    public function testMetadataIsUntouchedOutsideOfTheGeneratedResponses(): void
    {
        $inner = new ApiProperty();

        self::assertSame($inner, $this->metadata('shape', $inner, []));
        self::assertSame($inner, $this->metadata('shape', $inner, ['schema_type' => Schema::TYPE_INPUT]));
    }

    /**
     * @param array<string, string> $options
     */
    private function metadata(string $property, ApiProperty $inner = new ApiProperty(), array $options = ['schema_type' => Schema::TYPE_OUTPUT]): ApiProperty
    {
        $decorated = $this->createStub(PropertyMetadataFactoryInterface::class);
        $decorated->method('create')->willReturn($inner);

        return new PhpDocPropertyMetadataFactory($decorated)->create(self::class, $property, $options);
    }
}
