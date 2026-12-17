<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * The platform refuses a plugin name of more than 190 and a version of more than 64 characters with 422.
 * A "maxLength" in a released request schema is a breaking change, so version 1 states the limit as text
 * (owner decision 2026-12-17, review story R-2).
 */
final class PluginRegistrationLimitsTest extends TestCase
{
    #[DataProvider('limits')]
    public function testRegistrationFieldStatesItsLimit(string $field, string $limit): void
    {
        $document = Yaml::parseFile(dirname(__DIR__, 2) . '/openapi/merchant-api.v1.yaml');
        self::assertIsArray($document);
        $properties = $document['paths']['/plugins']['post']['requestBody']['content']['application/json']['schema']
            ['properties'] ?? null;
        self::assertIsArray($properties);

        $description = $properties[$field]['description'] ?? '';

        self::assertIsString($description);
        self::assertStringContainsString($limit . ' characters', $description);
        self::assertStringContainsString('422', $description);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function limits(): iterable
    {
        yield 'name' => ['name', '190'];
        yield 'version' => ['version', '64'];
    }
}
