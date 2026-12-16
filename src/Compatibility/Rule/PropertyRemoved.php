<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * A property of a released schema stays in the schema.
 */
final readonly class PropertyRemoved implements Rule
{
    public function name(): string
    {
        return 'property-removed';
    }

    public function violations(array $released, array $current): array
    {
        $removed = array_diff_key((array) ($released['properties'] ?? []), (array) ($current['properties'] ?? []));

        return array_map(
            static fn (int|string $name): string => sprintf('"%s" is no longer a property.', $name),
            array_keys($removed),
        );
    }
}
