<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Event;

/**
 * The events of the platform: each schema file "schemas/events/<name>.v<n>.json" is one event to which a
 * plugin can subscribe.
 *
 * @api The caller is in another package: the kernel refuses a subscription to an event that is not here.
 */
final class EventCatalog
{
    private const string FILE = '#/([a-z]+(?:\.[a-z_]+)+)\.v([0-9]+)\.json$#';

    /**
     * @return list<string> each event as "<name>@<version>", in alphabetical order
     */
    public static function names(): array
    {
        $names = [];
        foreach ((array) glob(dirname(__DIR__, 2) . '/schemas/events/*.json') as $file) {
            if (preg_match(self::FILE, (string) $file, $match) === 1) {
                $names[] = $match[1] . '@' . $match[2];
            }
        }
        sort($names);

        return $names;
    }
}
