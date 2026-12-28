<?php

declare(strict_types=1);

namespace App\Infrastructure\ApiPlatform\JsonSchema;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactory;
use ApiPlatform\JsonSchema\SchemaFactoryAwareInterface;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use App\Infrastructure\ApiPlatform\Serializer\ContextBuilder\AutoGroup;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Décrit chaque réponse avec les groupes qu'`AutoGroup` pose à la requête, que le générateur
 * d'OpenAPI ne voit pas : sans eux, la liste annonce aussi les champs réservés au détail. Chaque
 * ressource a donc deux schémas, `<ShortName>-item` et `<ShortName>-col`.
 *
 * Documentation seulement : aucune réponse n'en dépend.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsDecorator(decorates: 'api_platform.json_schema.schema_factory', priority: -5)]
final readonly class AutoGroupSchemaFactory implements SchemaFactoryInterface
{
    private const string ROOT_CLASS = 'auto_group_root_class';

    private const string ROOT_SHAPE = 'auto_group_root_shape';

    public function __construct(
        #[AutowireDecorated]
        private SchemaFactoryInterface $decorated,
    ) {
        if ($decorated instanceof SchemaFactoryAwareInterface) {
            $decorated->setSchemaFactory($this);
        }
    }

    public function buildSchema(string $className, string $format = 'json', string $type = Schema::TYPE_OUTPUT, ?Operation $operation = null, ?Schema $schema = null, ?array $serializerContext = null, bool $forceCollection = false): Schema
    {
        if (null === $serializerContext && $operation instanceof Operation && Schema::TYPE_OUTPUT === $type && str_starts_with($className, 'App\\')) {
            $shape = $operation instanceof GetCollection ? 'col' : 'item';
            $serializerContext = [
                ...$operation->getNormalizationContext() ?? [],
                'groups' => AutoGroup::groupsOf($operation, true),
                SchemaFactory::OPENAPI_DEFINITION_NAME => $shape,
                self::ROOT_CLASS => $className,
                self::ROOT_SHAPE => sprintf('%s.%s', $operation->getShortName(), $shape),
            ];
        }

        // Une ressource imbriquée dans une autre garde les groupes de celle-ci : elle n'a ni la forme
        // ni le nom de son propre détail.
        if (isset($serializerContext[self::ROOT_CLASS]) && $serializerContext[self::ROOT_CLASS] !== $className) {
            $serializerContext[SchemaFactory::OPENAPI_DEFINITION_NAME] = $serializerContext[self::ROOT_SHAPE];
        }

        return $this->decorated->buildSchema($className, $format, $type, $operation, $schema, $serializerContext, $forceCollection);
    }
}
