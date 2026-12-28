<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Integration\ApiPlatform\JsonSchema;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The front compares its fixtures to `/api/docs.jsonopenapi`: the schema of a response has to say
 * what the response really holds.
 */
final class OpenApiSchemaTest extends WebTestCase
{
    /**
     * A nested object written `array<string, mixed>`, or a list without `@var`, says nothing about
     * its fields: the front would accept any fixture there.
     */
    public function testEveryResponseIsFullyDescribed(): void
    {
        $opaque = [];

        foreach ($this->responseSchemas() as $name => $schema) {
            $opaque = [...$opaque, ...$this->opaqueNodes($schema, $name)];
        }

        self::assertSame([], $opaque);
    }

    public function testListLeavesOutTheFieldsOfTheItem(): void
    {
        $schemas = $this->responseSchemas();

        self::assertArrayHasKey('description', $schemas['ShopProduct-item']['properties']);
        self::assertArrayNotHasKey('description', $schemas['ShopProduct-col']['properties']);
    }

    /**
     * Inside a product, the category only shows the fields carrying the groups of the product.
     */
    public function testNestedResourceKeepsTheGroupsOfItsParent(): void
    {
        $schemas = $this->responseSchemas();

        self::assertSame(
            '#/components/schemas/ShopCategory-ShopProduct.item',
            $schemas['ShopProduct-item']['properties']['category']['$ref'],
        );
        self::assertArrayNotHasKey('slug', $schemas['ShopCategory-ShopProduct.item']['properties']);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function responseSchemas(): array
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->request('GET', '/api/docs.jsonopenapi');
        self::assertResponseIsSuccessful();

        /** @var array{components: array{schemas: array<string, array<string, mixed>>}} $document */
        $document = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        // Réponses de l'application : ni entrées (`*Input`), ni erreurs d'API Platform.
        return array_filter(
            $document['components']['schemas'],
            static fn (string $name): bool => 1 === preg_match('/-([A-Za-z]+\.)?(item|col)$/', $name),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return list<string>
     */
    private function opaqueNodes(array $schema, string $path): array
    {
        if (isset($schema['$ref'])) {
            return [];
        }

        $children = match (true) {
            isset($schema['anyOf']) => $schema['anyOf'],
            isset($schema['properties']) => $schema['properties'],
            in_array('array', (array) ($schema['type'] ?? []), true) => ['[]' => $schema['items'] ?? []],
            in_array('object', (array) ($schema['type'] ?? []), true) => ['{}' => $schema['additionalProperties'] ?? []],
            default => null,
        };

        if (null === $children) {
            return isset($schema['type']) ? [] : [$path];
        }

        $opaque = [];
        foreach ($children as $name => $child) {
            $opaque = [...$opaque, ...$this->opaqueNodes($child, sprintf('%s.%s', $path, $name))];
        }

        return $opaque;
    }
}
