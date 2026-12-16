<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Support;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Resolvers\SchemaResolver;
use Opis\JsonSchema\SchemaLoader;
use Opis\JsonSchema\Validator;
use RuntimeException;
use stdClass;
use Symfony\Component\Yaml\Yaml;

/**
 * Access to the contract files of the package for the tests: file lists, decoded documents and a validator
 * that knows the contract files and the meta-schemas.
 */
final class Contracts
{
    /** The contract files have no "$id". The validator loads them below this URI, so that relative references resolve. */
    public const string BASE_URI = 'https://contracts.oxid-nova.invalid/';
    public const string OPENAPI = 'openapi/merchant-api.v1.yaml';
    public const string GRAPHQL = 'graphql/storefront.v1.graphql';
    public const string JSON_SCHEMA = 'https://json-schema.org/draft/2020-12/schema';
    /** The structure of an OpenAPI 3.1 document. It does not look into the Schema Objects. */
    public const string OPENAPI_SCHEMA = 'https://spec.openapis.org/oas/3.1/schema/2025-11-23';
    /** The JSON Schema dialect of the Schema Objects of an OpenAPI 3.1 document. */
    public const string OPENAPI_DIALECT = 'https://spec.openapis.org/oas/3.1/dialect/2024-11-10';

    private const array META_SCHEMAS = [
        self::JSON_SCHEMA => 'json-schema-2020-12/schema.json',
        'https://json-schema.org/draft/2020-12/meta/core' => 'json-schema-2020-12/meta/core.json',
        'https://json-schema.org/draft/2020-12/meta/applicator' => 'json-schema-2020-12/meta/applicator.json',
        'https://json-schema.org/draft/2020-12/meta/unevaluated' => 'json-schema-2020-12/meta/unevaluated.json',
        'https://json-schema.org/draft/2020-12/meta/validation' => 'json-schema-2020-12/meta/validation.json',
        'https://json-schema.org/draft/2020-12/meta/format-annotation'
            => 'json-schema-2020-12/meta/format-annotation.json',
        'https://json-schema.org/draft/2020-12/meta/content' => 'json-schema-2020-12/meta/content.json',
        'https://json-schema.org/draft/2020-12/meta/meta-data' => 'json-schema-2020-12/meta/meta-data.json',
        self::OPENAPI_SCHEMA => 'openapi-3.1-schema.json',
        self::OPENAPI_DIALECT => 'openapi-3.1-dialect.json',
        'https://spec.openapis.org/oas/3.1/meta/2024-11-10' => 'openapi-3.1-meta.json',
    ];

    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * @return array<string, array{string}> data provider: each JSON Schema file of the package
     */
    public static function schemaFiles(): array
    {
        $files = [];
        foreach ((array) glob(self::root() . '/schemas/*/*.json') as $file) {
            $path = substr((string) $file, strlen(self::root()) + 1);
            $files[$path] = [$path];
        }

        return $files;
    }

    /**
     * A JSON or YAML file of the package, decoded with objects for maps.
     */
    public static function document(string $path): stdClass
    {
        $file = self::root() . '/' . $path;
        $document = str_ends_with($path, '.json')
            ? json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR)
            : Yaml::parseFile($file, Yaml::PARSE_OBJECT_FOR_MAP);
        if (!$document instanceof stdClass) {
            throw new RuntimeException($path . ' does not hold an object.');
        }

        return $document;
    }

    /**
     * @return string the violations of the document against the schema, as JSON; empty when the document is valid
     */
    public static function violations(mixed $document, string $schemaId): string
    {
        $error = self::validator()->validate($document, $schemaId)->error();

        return $error === null ? '' : (string) json_encode((new ErrorFormatter())->format($error), JSON_PRETTY_PRINT);
    }

    public static function validator(): Validator
    {
        $resolver = new SchemaResolver();
        $resolver->registerPrefix(self::BASE_URI, self::root());
        foreach (self::META_SCHEMAS as $id => $file) {
            $resolver->registerFile($id, self::root() . '/tests/fixtures/meta/' . $file);
        }
        $resolver->registerRaw(self::openApiSchema(), self::OPENAPI_SCHEMA);
        $validator = new Validator(new SchemaLoader(null, $resolver));
        $validator->setMaxErrors(10);
        // Without this option the library writes the "default" values of a schema into the validated document.
        $validator->parser()->setOption('allowDefaults', false);

        return $validator;
    }

    /**
     * The OpenAPI meta-schema points to its Schema Object with "$dynamicRef": "#meta". The validator library
     * resolves that to the document root. Without an extending schema, the dynamic reference and the static
     * reference "#/$defs/schema" have the same target, so the static one replaces it here.
     */
    private static function openApiSchema(): string
    {
        $file = self::root() . '/tests/fixtures/meta/' . self::META_SCHEMAS[self::OPENAPI_SCHEMA];
        $content = (string) file_get_contents($file);
        $schema = str_replace('"$dynamicRef": "#meta"', '"$ref": "#/$defs/schema"', $content, $count);
        if ($count === 0) {
            throw new RuntimeException('The OpenAPI meta-schema holds no dynamic reference to "#meta".');
        }

        return $schema;
    }
}
