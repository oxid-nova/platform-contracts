<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Tests\Support\Contracts;
use OxidNova\PlatformContracts\Tests\Support\References;
use OxidNova\PlatformContracts\Tests\Support\SchemaWalker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each JSON Schema file of the package is a valid schema of draft 2020-12, uses only keywords of the
 * specification, and refers only to files of the package.
 */
final class JsonSchemaValidityTest extends TestCase
{
    #[DataProvider('schemaFiles')]
    public function testSchemaDeclaresDraft202012(string $path): void
    {
        self::assertSame(Contracts::JSON_SCHEMA, Contracts::document($path)->{'$schema'} ?? null);
    }

    #[DataProvider('schemaFiles')]
    public function testSchemaIsValidAgainstTheMetaSchema(string $path): void
    {
        self::assertSame('', Contracts::violations(Contracts::document($path), Contracts::JSON_SCHEMA));
    }

    #[DataProvider('schemaFiles')]
    public function testSchemaUsesOnlyKeywordsOfTheSpecification(string $path): void
    {
        $unknown = [];
        foreach (SchemaWalker::subschemas(Contracts::document($path)) as $pointer => $schema) {
            foreach (SchemaWalker::unknownKeywords($schema) as $keyword) {
                $unknown[] = $pointer . '/' . $keyword;
            }
        }

        self::assertSame([], $unknown);
    }

    #[DataProvider('schemaFiles')]
    public function testEachReferenceResolvesToAFileOfThePackage(string $path): void
    {
        $references = References::of(Contracts::document($path));
        $broken = array_filter($references, static fn (string $ref): bool => !References::resolves($path, $ref));

        self::assertSame([], array_values($broken));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function schemaFiles(): array
    {
        return Contracts::schemaFiles();
    }
}
