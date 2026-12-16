<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility;

use OxidNova\PlatformContracts\Compatibility\Rule\ConstraintTightened;
use OxidNova\PlatformContracts\Compatibility\Rule\EnumValueRemoved;
use OxidNova\PlatformContracts\Compatibility\Rule\PropertyRemoved;
use OxidNova\PlatformContracts\Compatibility\Rule\RequiredAdded;
use OxidNova\PlatformContracts\Compatibility\Rule\StructureChanged;
use OxidNova\PlatformContracts\Compatibility\Rule\TypeNarrowed;

/**
 * Compares a released JSON Schema with the schema that replaces it. It applies each rule to each pair
 * of subschemas that have the same place in both schemas.
 */
final readonly class SchemaComparison
{
    private const array SUBSCHEMA = ['items', 'additionalProperties', 'unevaluatedItems', 'unevaluatedProperties'];
    private const array SUBSCHEMAS = [
        'properties', 'patternProperties', '$defs', 'dependentSchemas', 'allOf', 'anyOf', 'oneOf', 'prefixItems',
    ];

    /**
     * @param list<Rule> $rules
     */
    private function __construct(private array $rules)
    {
    }

    public static function withAllRules(): self
    {
        return new self([
            new PropertyRemoved(),
            new RequiredAdded(),
            new TypeNarrowed(),
            new EnumValueRemoved(),
            new ConstraintTightened(),
            new StructureChanged(),
        ]);
    }

    /**
     * @param mixed $released a decoded schema: an array, or a boolean
     * @param string $location the file of the schema with "#"; the JSON pointer of a subschema follows it
     * @return list<Violation>
     */
    public function compare(mixed $released, mixed $current, string $location): array
    {
        if (!is_array($released) || !is_array($current)) {
            return self::isLooser($released, $current)
                ? []
                : [new Violation($location, 'structure-changed', 'The schema was replaced.')];
        }
        $found = [];
        foreach ($this->rules as $rule) {
            foreach ($rule->violations($released, $current) as $message) {
                $found[] = new Violation($location, $rule->name(), $message);
            }
        }
        $counterparts = self::subschemas($current);
        foreach (array_intersect_key(self::subschemas($released), $counterparts) as $path => $subschema) {
            $found = [...$found, ...$this->compare($subschema, $counterparts[$path], $location . '/' . $path)];
        }

        return $found;
    }

    /**
     * A pair with a boolean schema: "true" accepts each value, "false" accepts no value.
     */
    private static function isLooser(mixed $released, mixed $current): bool
    {
        return $released === $current || $current === true || $released === false;
    }

    /**
     * @param array<array-key, mixed> $schema
     * @return array<string, mixed> the direct subschemas, each with its path below the schema
     */
    private static function subschemas(array $schema): array
    {
        $found = array_intersect_key($schema, array_flip(self::SUBSCHEMA));
        foreach (self::SUBSCHEMAS as $keyword) {
            foreach ((array) ($schema[$keyword] ?? []) as $name => $subschema) {
                $found[$keyword . '/' . $name] = $subschema;
            }
        }

        return $found;
    }
}
