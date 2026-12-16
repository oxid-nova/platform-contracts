<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use GraphQL\Error\Error;
use GraphQL\Language\Parser;
use GraphQL\Utils\BuildSchema;
use GraphQL\Validator\DocumentValidator;
use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The examples of the architecture document agree with the contracts.
 */
final class DocumentedExamplesTest extends TestCase
{
    private const string EXAMPLES = '/tests/fixtures/examples/';

    #[DataProvider('jsonExamples')]
    public function testJsonExampleAgreesWithItsSchema(string $example, string $schema): void
    {
        $content = trim((string) file_get_contents(Contracts::root() . self::EXAMPLES . $example));
        $records = str_ends_with($example, '.ndjson') ? explode("\n", $content) : [$content];

        foreach ($records as $record) {
            $document = json_decode($record, false, 512, JSON_THROW_ON_ERROR);

            self::assertSame('', Contracts::violations($document, Contracts::BASE_URI . $schema), $record);
        }
    }

    public function testManifestExampleAgreesWithTheManifestSchema(): void
    {
        $file = Contracts::root() . self::EXAMPLES . 'merchant-module.composer.json';
        $composer = json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(stdClass::class, $composer);
        $extra = $composer->extra ?? null;
        self::assertInstanceOf(stdClass::class, $extra);
        $manifest = $extra->platform ?? null;

        self::assertInstanceOf(stdClass::class, $manifest);
        self::assertSame('', Contracts::violations($manifest, Contracts::BASE_URI . 'schemas/plugin/manifest.v1.json'));
    }

    #[DataProvider('graphQlExamples')]
    public function testGraphQlExampleIsValidForTheStorefrontSchema(string $example): void
    {
        $schema = BuildSchema::build((string) file_get_contents(Contracts::root() . '/' . Contracts::GRAPHQL));
        $operation = Parser::parse((string) file_get_contents(Contracts::root() . self::EXAMPLES . $example));

        $errors = DocumentValidator::validate($schema, $operation);

        self::assertSame([], array_map(static fn (Error $error): string => $error->getMessage(), $errors));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function jsonExamples(): array
    {
        return [
            'hook request (10.2.5)' => [
                'pricing.line_items.calculate.request.json',
                'schemas/hooks/pricing.line_items.calculate.v1.request.json',
            ],
            'hook response (10.2.5)' => [
                'pricing.line_items.calculate.response.json',
                'schemas/hooks/pricing.line_items.calculate.v1.response.json',
            ],
            'bulk products (10.4.9)' => ['products.ndjson', 'schemas/bulk/products.v1.json'],
            'bulk error report (10.4.10)' => ['error-report-line.ndjson', 'schemas/bulk/error-report-line.v1.json'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function graphQlExamples(): array
    {
        return ['product page (10.3.4)' => ['product-page.graphql'], 'add to cart (10.3.4)' => ['add-to-cart.graphql']];
    }
}
