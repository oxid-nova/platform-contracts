<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit\Event;

use OxidNova\PlatformContracts\Event\EventCatalog;
use PHPUnit\Framework\TestCase;

/**
 * The events to which a plugin can subscribe are the event schema files of the package.
 */
final class EventCatalogTest extends TestCase
{
    public function testEachEventSchemaFileIsOneNameWithVersion(): void
    {
        $files = (array) glob(dirname(__DIR__, 3) . '/schemas/events/*.json');
        $names = EventCatalog::names();

        self::assertCount(count($files), $names);
        self::assertContains('plugin.state_changed@1', $names);
        self::assertContains('order.created@1', $names);
    }

    public function testNamesAreInAlphabeticalOrder(): void
    {
        $names = EventCatalog::names();
        $sorted = $names;
        sort($sorted);

        self::assertSame($sorted, $names);
    }
}
