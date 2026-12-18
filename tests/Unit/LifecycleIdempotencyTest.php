<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * A change of the plugin state accepts the header "Idempotency-Key" (sprint 09, story H-7): the merchant SDK
 * sends a call with a key again after a network failure (architecture document, section 16.4 rule 3).
 */
final class LifecycleIdempotencyTest extends TestCase
{
    #[DataProvider('stateChanges')]
    public function testStateChangeAcceptsAnIdempotencyKey(string $path, string $method): void
    {
        $document = (array) Yaml::parseFile(dirname(__DIR__, 2) . '/openapi/merchant-api.v1.yaml');
        $paths = (array) ($document['paths'] ?? []);
        $operation = (array) (((array) ($paths[$path] ?? []))[$method] ?? []);

        self::assertContains(
            ['$ref' => '#/components/parameters/IdempotencyKey'],
            (array) ($operation['parameters'] ?? []),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function stateChanges(): iterable
    {
        yield 'enablePlugin' => ['/plugins/{pluginId}/enable', 'post'];
        yield 'disablePlugin' => ['/plugins/{pluginId}/disable', 'post'];
        yield 'uninstallPlugin' => ['/plugins/{pluginId}', 'delete'];
    }
}
