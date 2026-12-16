<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * Changes that the check cannot prove to be compatible: a reference, a condition, or the number of
 * alternatives of a released schema changed. Such a change needs a new version file.
 */
final readonly class StructureChanged implements Rule
{
    private const array SAME_VALUE = [
        '$ref', '$dynamicRef', 'not', 'if', 'then', 'else', 'contains', 'propertyNames', 'dependentRequired',
    ];
    private const array SAME_COUNT = ['allOf', 'anyOf', 'oneOf', 'prefixItems'];
    private const array NO_NEW_ENTRY = ['patternProperties', 'dependentSchemas'];

    public function name(): string
    {
        return 'structure-changed';
    }

    public function violations(array $released, array $current): array
    {
        $changed = [
            ...array_filter(
                self::SAME_VALUE,
                static fn (string $key): bool => self::canonical($released[$key] ?? null)
                    !== self::canonical($current[$key] ?? null),
            ),
            ...array_filter(
                self::SAME_COUNT,
                static fn (string $key): bool => count((array) ($released[$key] ?? []))
                    !== count((array) ($current[$key] ?? [])),
            ),
            ...array_filter(
                self::NO_NEW_ENTRY,
                static fn (string $key): bool => array_diff_key(
                    (array) ($current[$key] ?? []),
                    (array) ($released[$key] ?? []),
                ) !== [],
            ),
        ];

        return array_map(static fn (string $key): string => sprintf('"%s" changed.', $key), $changed);
    }

    /**
     * @return string the value as JSON, with the keys of each object in one order
     */
    private static function canonical(mixed $value): string
    {
        return (string) json_encode(self::sorted($value));
    }

    private static function sorted(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $sorted = array_map(self::sorted(...), $value);
        if (!array_is_list($sorted)) {
            ksort($sorted);
        }

        return $sorted;
    }
}
