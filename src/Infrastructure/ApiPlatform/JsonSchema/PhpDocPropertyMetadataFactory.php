<?php

declare(strict_types=1);

namespace App\Infrastructure\ApiPlatform\JsonSchema;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use DateTimeInterface;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\ArrayShapeType;
use Symfony\Component\TypeInfo\Type\CollectionType;
use Symfony\Component\TypeInfo\Type\NullableType;
use Symfony\Component\TypeInfo\Type\ObjectType;
use Symfony\Component\TypeInfo\TypeIdentifier;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;

/**
 * Donne au schéma des réponses ce que seul le PHPDoc d'une propriété `array` sait dire : le type des
 * éléments d'une liste, les champs d'un objet (`array{…}`). Marque aussi `required` ce qui est
 * toujours dans la réponse : une propriété à `null`, ou réservée par `security`, en est absente.
 *
 * N'agit que pendant la génération du schéma (`schema_type`, que le sérialiseur ne passe jamais) :
 * lire ces PHPDoc à l'exécution changerait aussi la dénormalisation et les relations détectées.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsDecorator(decorates: 'api_platform.metadata.property.metadata_factory', priority: 32)]
final readonly class PhpDocPropertyMetadataFactory implements PropertyMetadataFactoryInterface
{
    private TypeResolver $typeResolver;

    public function __construct(
        #[AutowireDecorated]
        private PropertyMetadataFactoryInterface $decorated,
    ) {
        $this->typeResolver = TypeResolver::create();
    }

    public function create(string $resourceClass, string $property, array $options = []): ApiProperty
    {
        $metadata = $this->decorated->create($resourceClass, $property, $options);

        if (Schema::TYPE_OUTPUT !== ($options['schema_type'] ?? null) || !str_starts_with($resourceClass, 'App\\')) {
            return $metadata;
        }

        $type = $this->typeResolver->resolve(new ReflectionProperty($resourceClass, $property));
        $metadata = $metadata
            ->withNativeType($type)
            ->withRequired(!$type->isNullable() && null === $metadata->getSecurity());

        // API Platform décrit seul les listes et les tables ; il ne connaît pas les `array{…}`.
        return $this->hasShape($type) ? $metadata->withSchema($this->schemaOf($type)) : $metadata;
    }

    private function hasShape(Type $type): bool
    {
        return match (true) {
            $type instanceof ArrayShapeType => true,
            $type instanceof NullableType => $this->hasShape($type->getWrappedType()),
            $type instanceof CollectionType => $this->hasShape($type->getCollectionValueType()),
            default => false,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function schemaOf(Type $type): array
    {
        if ($type instanceof NullableType) {
            $schema = $this->schemaOf($type->getWrappedType());

            return [...$schema, 'type' => [$schema['type'], 'null']];
        }

        if ($type instanceof ArrayShapeType) {
            $shape = $type->getShape();

            return [
                'type' => 'object',
                'properties' => array_map(fn (array $field): array => $this->schemaOf($field['type']), $shape),
                'required' => array_keys(array_filter($shape, static fn (array $field): bool => !$field['optional'])),
                'additionalProperties' => false,
            ];
        }

        if ($type instanceof CollectionType) {
            return ['type' => 'array', 'items' => $this->schemaOf($type->getCollectionValueType())];
        }

        if ($type instanceof ObjectType && is_a($type->getClassName(), DateTimeInterface::class, true)) {
            return ['type' => 'string', 'format' => 'date-time'];
        }

        return ['type' => match (true) {
            $type->isIdentifiedBy(TypeIdentifier::INT) => 'integer',
            $type->isIdentifiedBy(TypeIdentifier::FLOAT) => 'number',
            $type->isIdentifiedBy(TypeIdentifier::BOOL) => 'boolean',
            default => 'string',
        }];
    }
}
