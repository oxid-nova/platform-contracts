<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * Each type that a released schema accepts stays accepted.
 */
final readonly class TypeNarrowed implements Rule
{
    public function name(): string
    {
        return 'type-narrowed';
    }

    public function violations(array $released, array $current): array
    {
        $accepted = self::types($current);
        if ($accepted === null) {
            return [];
        }
        $before = self::types($released);
        if ($before === null) {
            return [sprintf('The type is now limited to %s.', implode(', ', $accepted))];
        }

        return array_values(array_map(
            static fn (string $type): string => sprintf('The type "%s" is no longer accepted.', $type),
            array_diff($before, $accepted),
        ));
    }

    /**
     * @param array<array-key, mixed> $schema
     * @return list<string>|null the accepted types; null when the schema accepts each type
     */
    private static function types(array $schema): ?array
    {
        if (!array_key_exists('type', $schema)) {
            return null;
        }
        $types = array_values(array_filter((array) $schema['type'], is_string(...)));
        if (in_array('number', $types, true) && !in_array('integer', $types, true)) {
            $types[] = 'integer';
        }

        return $types;
    }
}
