<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit\Api;

use OxidNova\PlatformContracts\Api\MerchantApi;
use OxidNova\PlatformContracts\Api\SchemaError;
use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The check of the path and query parameters of a request against the parameters that the contract
 * declares for its operation. A parameter comes as a text; the schema gives its type.
 */
final class RequestParametersTest extends TestCase
{
    /**
     * @param array<string, string> $path
     * @param array<string, string> $query
     */
    #[DataProvider('parametersOfTheContract')]
    public function testParametersThatTheContractPermitsHaveNoError(string $operation, array $path, array $query): void
    {
        self::assertSame([], MerchantApi::version1()->parameterErrors($operation, $path, $query));
    }

    /**
     * @return iterable<string, array{string, array<string, string>, array<string, string>}>
     */
    public static function parametersOfTheContract(): iterable
    {
        yield 'no optional parameter' => ['listProducts', [], []];
        yield 'each parameter' => [
            'listProducts',
            [],
            ['cursor' => 'abc', 'limit' => '500', 'updated_since' => '2026-12-21T10:00:00Z', 'category' => 'shoes'],
        ];
        yield 'smallest limit' => ['exportAuditLog', [], ['limit' => '1']];
        yield 'time with an offset' => ['exportAuditLog', [], ['since' => '2026-12-21T10:00:00+01:00']];
        yield 'path parameter' => ['getProduct', ['sku' => str_repeat('s', 64)], []];
        yield 'value of the list' => ['createExportJob', ['entity' => 'orders'], []];
        yield 'parameter that the contract does not name' => ['listCategories', [], ['sort' => 'name']];
        yield 'operation without a parameter' => ['listPlugins', [], ['limit' => 'many']];
    }

    /**
     * @param array<string, string> $path
     * @param array<string, string> $query
     */
    #[DataProvider('parametersThatBreakTheContract')]
    public function testParameterThatBreaksTheContractIsNamed(
        string $operation,
        array $path,
        array $query,
        string $parameter,
    ): void {
        $errors = MerchantApi::version1()->parameterErrors($operation, $path, $query);

        self::assertSame(
            [$parameter],
            array_map(static fn (SchemaError $error): string => $error->pointer, $errors),
        );
        self::assertNotSame('', $errors[0]->message);
    }

    /**
     * @return iterable<string, array{string, array<string, string>, array<string, string>, string}>
     */
    public static function parametersThatBreakTheContract(): iterable
    {
        yield 'limit that is no number' => ['listProducts', [], ['limit' => 'ten'], 'limit'];
        yield 'limit with a fraction' => ['listProducts', [], ['limit' => '1.5'], 'limit'];
        yield 'limit of zero' => ['listCategories', [], ['limit' => '0'], 'limit'];
        yield 'limit above the maximum' => ['exportAuditLog', [], ['limit' => '501'], 'limit'];
        yield 'empty limit' => ['exportAuditLog', [], ['limit' => ''], 'limit'];
        yield 'time without a zone' => ['exportAuditLog', [], ['since' => '2026-12-21 10:00:00'], 'since'];
        yield 'date that is no time' => ['listProducts', [], ['updated_since' => 'yesterday'], 'updated_since'];
        yield 'path parameter that is too long' => ['getProduct', ['sku' => str_repeat('s', 65)], [], 'sku'];
        yield 'value that the list does not have' => ['createExportJob', ['entity' => 'invoices'], [], 'entity'];
        yield 'path parameter that is absent' => ['getProduct', [], [], 'sku'];
    }

    public function testEachBrokenParameterIsNamed(): void
    {
        $query = ['limit' => '0', 'updated_since' => 'x'];

        $errors = MerchantApi::version1()->parameterErrors('listProducts', [], $query);

        self::assertCount(2, $errors);
    }

    /**
     * A header is not a parameter of this check: the kernel reads "Idempotency-Key" itself.
     */
    public function testHeaderParameterIsNotChecked(): void
    {
        self::assertSame([], MerchantApi::version1()->parameterErrors('enablePlugin', ['pluginId' => 'acme'], []));
    }

    /**
     * The check reads the parameters of the operation only. A parameter at the path would not be checked.
     */
    public function testContractDeclaresParametersAtTheOperationsOnly(): void
    {
        $paths = Contracts::document(Contracts::OPENAPI)->paths;
        self::assertInstanceOf(stdClass::class, $paths);

        foreach (get_object_vars($paths) as $path => $item) {
            self::assertInstanceOf(stdClass::class, $item);
            self::assertObjectNotHasProperty('parameters', $item, $path);
        }
    }
}
