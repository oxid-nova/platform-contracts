<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use GraphQL\Utils\BuildSchema;
use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\TestCase;

/**
 * The SDL file of the storefront API parses and is a valid GraphQL schema.
 */
final class GraphQlSdlValidityTest extends TestCase
{
    public function testSdlIsAValidSchema(): void
    {
        $schema = BuildSchema::build((string) file_get_contents(Contracts::root() . '/' . Contracts::GRAPHQL));
        $schema->assertValid();

        self::assertNotNull($schema->getQueryType());
        self::assertNotNull($schema->getMutationType());
    }
}
