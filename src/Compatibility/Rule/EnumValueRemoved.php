<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * Each value of a released enumeration stays in the enumeration.
 */
final readonly class EnumValueRemoved implements Rule
{
    public function name(): string
    {
        return 'enum-value-removed';
    }

    public function violations(array $released, array $current): array
    {
        if (!is_array($released['enum'] ?? null) || !is_array($current['enum'] ?? null)) {
            return [];
        }
        $kept = $current['enum'];
        $removed = array_filter($released['enum'], static fn (mixed $value): bool => !in_array($value, $kept, true));

        return array_values(array_map(
            static fn (mixed $value): string => sprintf('The value %s is no longer accepted.', json_encode($value)),
            $removed,
        ));
    }
}
