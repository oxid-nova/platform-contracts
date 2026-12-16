<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Support;

use stdClass;

/**
 * Visits each subschema of a JSON Schema (draft 2020-12), with its JSON pointer.
 */
final class SchemaWalker
{
    /** Keywords of draft 2020-12 and of the OpenAPI 3.1 dialect. A keyword that starts with "x-" is an extension. */
    public const array KNOWN_KEYWORDS = [
        '$schema', '$id', '$ref', '$anchor', '$dynamicRef', '$dynamicAnchor', '$vocabulary', '$comment', '$defs',
        'allOf', 'anyOf', 'oneOf', 'not', 'if', 'then', 'else', 'dependentSchemas',
        'prefixItems', 'items', 'contains', 'properties', 'patternProperties', 'additionalProperties',
        'propertyNames', 'unevaluatedItems', 'unevaluatedProperties',
        'type', 'enum', 'const', 'multipleOf', 'maximum', 'exclusiveMaximum', 'minimum', 'exclusiveMinimum',
        'maxLength', 'minLength', 'pattern', 'maxItems', 'minItems', 'uniqueItems', 'maxContains', 'minContains',
        'maxProperties', 'minProperties', 'required', 'dependentRequired',
        'format', 'contentEncoding', 'contentMediaType', 'contentSchema',
        'title', 'description', 'default', 'deprecated', 'readOnly', 'writeOnly', 'examples',
        'discriminator', 'xml', 'externalDocs', 'example',
    ];

    private const array SCHEMA = [
        'not', 'if', 'then', 'else', 'items', 'contains', 'additionalProperties', 'propertyNames',
        'unevaluatedItems', 'unevaluatedProperties', 'contentSchema',
    ];
    private const array SCHEMA_LIST = ['allOf', 'anyOf', 'oneOf', 'prefixItems'];
    private const array SCHEMA_MAP = ['$defs', 'properties', 'patternProperties', 'dependentSchemas'];

    /**
     * @return iterable<string, stdClass> JSON pointer => subschema, the schema itself first
     */
    public static function subschemas(stdClass $schema, string $pointer = ''): iterable
    {
        yield $pointer => $schema;
        foreach (get_object_vars($schema) as $keyword => $value) {
            yield from self::below($keyword, $value, $pointer . '/' . $keyword);
        }
    }

    /**
     * @return list<string> the keywords of the subschema that the specification does not know
     */
    public static function unknownKeywords(stdClass $schema): array
    {
        $keywords = array_map(strval(...), array_keys(get_object_vars($schema)));
        $unknown = array_diff($keywords, self::KNOWN_KEYWORDS);

        return array_values(array_filter($unknown, static fn (string $name): bool => !str_starts_with($name, 'x-')));
    }

    /**
     * @return iterable<string, stdClass>
     */
    private static function below(string $keyword, mixed $value, string $pointer): iterable
    {
        if (in_array($keyword, self::SCHEMA, true)) {
            $value = [$value];
            $pointer = substr($pointer, 0, -1 - strlen($keyword));
            $names = [$keyword];
        }
        $isCollection = in_array($keyword, [...self::SCHEMA, ...self::SCHEMA_LIST, ...self::SCHEMA_MAP], true);
        if (!$isCollection || (!is_array($value) && !$value instanceof stdClass)) {
            return;
        }
        foreach ((array) $value as $name => $item) {
            if ($item instanceof stdClass) {
                yield from self::subschemas($item, $pointer . '/' . ($names[$name] ?? $name));
            }
        }
    }
}
