<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility;

/**
 * One rule of the compatibility check. It compares a released subschema with the subschema that replaces it.
 * A rule looks only at the keywords of the subschema itself; the comparison visits the nested subschemas.
 */
interface Rule
{
    public function name(): string;

    /**
     * @param array<array-key, mixed> $released
     * @param array<array-key, mixed> $current
     * @return list<string> one message for each violation of the rule
     */
    public function violations(array $released, array $current): array;
}
