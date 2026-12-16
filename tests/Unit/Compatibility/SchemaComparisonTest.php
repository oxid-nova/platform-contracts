<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit\Compatibility;

use OxidNova\PlatformContracts\Compatibility\SchemaComparison;
use OxidNova\PlatformContracts\Compatibility\Violation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule list of the JSON Schema compatibility check. A released schema file may change only in a way
 * that the check can prove to be compatible.
 */
final class SchemaComparisonTest extends TestCase
{
    private const array MONEY = [
        'type' => 'object',
        'properties' => [
            'amount' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1000],
            'currency' => ['type' => 'string', 'enum' => ['EUR', 'USD'], 'maxLength' => 3, 'minLength' => 3],
            'note' => ['type' => ['string', 'null']],
            'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 5],
            'owner' => ['$ref' => './customer-ref.json'],
            'either' => ['anyOf' => [['type' => 'string'], ['type' => 'integer']]],
            'free' => [],
        ],
        'required' => ['amount'],
    ];

    /**
     * @param array<string, mixed> $change replaces values of the schema, addressed by a path with dots
     * @param list<string> $expected "rule at pointer" of each violation
     */
    #[DataProvider('changes')]
    public function testChangeOfAReleasedSchema(array $change, array $expected): void
    {
        $new = self::MONEY;
        foreach ($change as $path => $value) {
            $new = self::with($new, explode('.', $path), $value);
        }

        $violations = SchemaComparison::withAllRules()->compare(self::MONEY, $new, 'money.json#');

        self::assertSame(
            $expected,
            array_map(static fn (Violation $found): string => $found->rule . ' at ' . $found->location, $violations),
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function changes(): array
    {
        return self::compatibleChanges() + self::breakingChanges() + self::unprovableChanges();
    }

    public function testViolationNamesTheLocationAndTheReason(): void
    {
        $new = self::with(self::MONEY, ['required'], ['amount', 'currency']);

        $violations = SchemaComparison::withAllRules()->compare(self::MONEY, $new, 'money.json#');

        self::assertCount(1, $violations);
        self::assertSame(
            'money.json#: required-added: "currency" is a new required property.',
            (string) $violations[0],
        );
    }

    public function testBooleanSchemaThatChangesIsAViolation(): void
    {
        $comparison = SchemaComparison::withAllRules();

        self::assertSame([], $comparison->compare(true, true, '#'));
        self::assertCount(1, $comparison->compare(true, ['type' => 'string'], '#'));
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    private static function compatibleChanges(): array
    {
        return [
            'no change' => [[], []],
            'new optional property' => [['properties.comment' => ['type' => 'string']], []],
            'annotations change' => [['title' => 'Money', 'description' => 'New text', 'x-key' => ['amount']], []],
            'limit raised' => [['properties.amount.maximum' => 5000, 'properties.tags.maxItems' => 9], []],
            'lower limit lowered' => [['properties.currency.minLength' => 1], []],
            'enum value added' => [['properties.currency.enum' => ['EUR', 'USD', 'CHF']], []],
            'type widened' => [['properties.amount.type' => 'number'], []],
            'type added to a list' => [['properties.note.type' => ['string', 'null', 'integer']], []],
            'required property becomes optional' => [['required' => []], []],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    private static function breakingChanges(): array
    {
        $at = 'money.json#/properties/';

        return [
            'property removed' => [['properties.note' => null], ['property-removed at money.json#']],
            'new required field' => [['required' => ['amount', 'currency']], ['required-added at money.json#']],
            'type changed' => [['properties.amount.type' => 'string'], ['type-narrowed at ' . $at . 'amount']],
            'type removed from a list' => [['properties.note.type' => 'string'], ['type-narrowed at ' . $at . 'note']],
            'type added to a free value' => [
                ['properties.free.type' => 'string'],
                ['type-narrowed at ' . $at . 'free'],
            ],
            'enum value removed' => [
                ['properties.currency.enum' => ['EUR']],
                ['enum-value-removed at ' . $at . 'currency'],
            ],
            'upper limit lowered' => [
                ['properties.amount.maximum' => 999],
                ['constraint-tightened at ' . $at . 'amount'],
            ],
            'lower limit raised' => [['properties.amount.minimum' => 1], ['constraint-tightened at ' . $at . 'amount']],
            'limit added' => [['properties.note.maxLength' => 10], ['constraint-tightened at ' . $at . 'note']],
            'pattern added' => [['properties.note.pattern' => '^a'], ['constraint-tightened at ' . $at . 'note']],
            'format added' => [['properties.note.format' => 'email'], ['constraint-tightened at ' . $at . 'note']],
            'enum added' => [['properties.note.enum' => ['a']], ['constraint-tightened at ' . $at . 'note']],
            'const added' => [['properties.note.const' => 'a'], ['constraint-tightened at ' . $at . 'note']],
            'object closed' => [['additionalProperties' => false], ['constraint-tightened at money.json#']],
            'nested change' => [
                ['properties.tags.items.maxLength' => 8],
                ['constraint-tightened at ' . $at . 'tags/items'],
            ],
            'item schema added' => [
                ['properties.free.items' => ['type' => 'string']],
                ['constraint-tightened at ' . $at . 'free'],
            ],
        ];
    }

    /**
     * Changes that the check cannot prove to be compatible.
     *
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    private static function unprovableChanges(): array
    {
        $at = 'money.json#/properties/';

        return [
            'reference changed' => [
                ['properties.owner.$ref' => './other.json'],
                ['structure-changed at ' . $at . 'owner'],
            ],
            'alternative removed' => [
                ['properties.either.anyOf' => [['type' => 'string']]],
                ['structure-changed at ' . $at . 'either'],
            ],
            'alternative narrowed' => [
                ['properties.either.anyOf.0.maxLength' => 3],
                ['constraint-tightened at ' . $at . 'either/anyOf/0'],
            ],
            'condition added' => [['not' => ['required' => ['note']]], ['structure-changed at money.json#']],
        ];
    }

    /**
     * @param array<array-key, mixed> $schema
     * @param list<string> $path
     * @return array<array-key, mixed>
     */
    private static function with(array $schema, array $path, mixed $value): array
    {
        $key = array_shift($path);
        if ($path !== []) {
            $schema[$key] = self::with((array) ($schema[$key] ?? []), $path, $value);

            return $schema;
        }
        if ($value === null) {
            unset($schema[$key]);

            return $schema;
        }
        $schema[$key] = $value;

        return $schema;
    }
}
