<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * A released schema gets no new required property.
 */
final readonly class RequiredAdded implements Rule
{
    public function name(): string
    {
        return 'required-added';
    }

    public function violations(array $released, array $current): array
    {
        $added = array_diff(self::names($current), self::names($released));

        return array_values(array_map(
            static fn (string $name): string => sprintf('"%s" is a new required property.', $name),
            $added,
        ));
    }

    /**
     * @param array<array-key, mixed> $schema
     * @return list<string>
     */
    private static function names(array $schema): array
    {
        return array_values(array_filter((array) ($schema['required'] ?? []), is_string(...)));
    }
}
