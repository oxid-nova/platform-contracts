<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility\Rule;

use OxidNova\PlatformContracts\Compatibility\Rule;

/**
 * A released schema gets no new limit, and no limit of it becomes tighter.
 */
final readonly class ConstraintTightened implements Rule
{
    private const array UPPER_LIMITS = [
        'maxLength', 'maxItems', 'maxProperties', 'maxContains', 'maximum', 'exclusiveMaximum',
    ];
    private const array LOWER_LIMITS = [
        'minLength', 'minItems', 'minProperties', 'minContains', 'minimum', 'exclusiveMinimum',
    ];
    /** A new or changed value of these keywords can reject a value that was valid. */
    private const array FIXED = ['pattern', 'format', 'multipleOf', 'const', 'contentEncoding', 'contentMediaType'];
    /** These keywords limit values that were free when the keyword was not there. */
    private const array ADDED = [
        'enum', 'uniqueItems', 'items', 'additionalProperties', 'unevaluatedItems', 'unevaluatedProperties',
    ];

    public function name(): string
    {
        return 'constraint-tightened';
    }

    public function violations(array $released, array $current): array
    {
        $tighter = [
            ...array_filter(self::UPPER_LIMITS, static fn (string $key) => self::isLower($current, $released, $key)),
            ...array_filter(self::LOWER_LIMITS, static fn (string $key) => self::isLower($released, $current, $key)),
            ...array_filter(self::FIXED, static fn (string $key) => self::isChanged($released, $current, $key)),
            ...array_filter(self::ADDED, static fn (string $key) => self::isAdded($released, $current, $key)),
        ];

        return array_map(
            static fn (string $key) => sprintf('"%s" is new or tighter: %s.', $key, json_encode($current[$key])),
            $tighter,
        );
    }

    /**
     * @param array<array-key, mixed> $low
     * @param array<array-key, mixed> $high
     * @return bool true when the limit of $low is below the limit of $high; no limit is the highest limit
     */
    private static function isLower(array $low, array $high, string $keyword): bool
    {
        $limit = $low[$keyword] ?? null;
        if (!is_int($limit) && !is_float($limit)) {
            return false;
        }
        $other = $high[$keyword] ?? null;

        return (!is_int($other) && !is_float($other)) || $limit < $other;
    }

    /**
     * @param array<array-key, mixed> $released
     * @param array<array-key, mixed> $current
     */
    private static function isChanged(array $released, array $current, string $keyword): bool
    {
        return array_key_exists($keyword, $current) && ($released[$keyword] ?? null) !== $current[$keyword];
    }

    /**
     * @param array<array-key, mixed> $released
     * @param array<array-key, mixed> $current
     */
    private static function isAdded(array $released, array $current, string $keyword): bool
    {
        $added = array_key_exists($keyword, $current) && !array_key_exists($keyword, $released);

        return $added && $current[$keyword] !== true && ($keyword !== 'uniqueItems' || $current[$keyword] !== false);
    }
}
