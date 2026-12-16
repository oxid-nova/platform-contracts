<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Tests\Support\Contracts;
use OxidNova\PlatformContracts\Tests\Support\References;
use OxidNova\PlatformContracts\Tests\Support\SchemaWalker;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The OpenAPI file is a valid OpenAPI 3.1 document, and its references resolve inside the package.
 */
final class OpenApiValidityTest extends TestCase
{
    public function testDocumentIsValidOpenApi31(): void
    {
        self::assertSame('', Contracts::violations(Contracts::document(Contracts::OPENAPI), Contracts::OPENAPI_SCHEMA));
    }

    public function testEachReferenceResolvesInsideThePackage(): void
    {
        $references = References::of(Contracts::document(Contracts::OPENAPI));
        $broken = array_filter(
            $references,
            static fn (string $reference): bool => !References::resolves(Contracts::OPENAPI, $reference),
        );

        self::assertNotSame([], $references);
        self::assertSame([], array_values(array_unique($broken)));
    }

    public function testEachSchemaObjectIsValidInTheOpenApiDialect(): void
    {
        $invalid = [];
        foreach (self::schemaObjects(Contracts::document(Contracts::OPENAPI), '') as $location => $schema) {
            $invalid[$location] = Contracts::violations($schema, Contracts::OPENAPI_DIALECT);
        }

        self::assertNotSame([], $invalid);
        self::assertSame([], array_filter($invalid));
    }

    public function testInlineSchemasUseOnlyKeywordsOfTheSpecification(): void
    {
        $unknown = [];
        foreach (self::schemaObjects(Contracts::document(Contracts::OPENAPI), '') as $location => $inline) {
            foreach (SchemaWalker::subschemas($inline, $location) as $pointer => $schema) {
                foreach (SchemaWalker::unknownKeywords($schema) as $keyword) {
                    $unknown[] = $pointer . '/' . $keyword;
                }
            }
        }

        self::assertSame([], $unknown);
    }

    public function testEachOperationHasAUniqueOperationId(): void
    {
        $ids = [];
        foreach (get_object_vars((object) (Contracts::document(Contracts::OPENAPI)->paths ?? [])) as $path => $item) {
            $operations = array_intersect_key((array) $item, array_flip(['get', 'put', 'post', 'delete', 'patch']));
            foreach ($operations as $method => $operation) {
                self::assertInstanceOf(stdClass::class, $operation);
                self::assertIsString($operation->operationId ?? null, $method . ' ' . $path);
                $ids[] = $operation->operationId;
            }
        }

        self::assertNotSame([], $ids);
        self::assertSame($ids, array_values(array_unique($ids)));
    }

    /**
     * The Schema Objects of the document: the entries of "components.schemas" and each value of a "schema" key.
     *
     * @return iterable<string, stdClass>
     */
    private static function schemaObjects(mixed $node, string $pointer): iterable
    {
        if (!is_array($node) && !$node instanceof stdClass) {
            return;
        }
        foreach ((array) $node as $key => $value) {
            $location = $pointer . '/' . $key;
            if ($pointer === '/components' && $key === 'schemas') {
                yield from array_filter((array) $value, static fn (mixed $schema): bool => $schema instanceof stdClass);
                continue;
            }
            if ($key === 'schema' && $value instanceof stdClass) {
                yield $location => $value;
                continue;
            }
            yield from self::schemaObjects($value, $location);
        }
    }
}
