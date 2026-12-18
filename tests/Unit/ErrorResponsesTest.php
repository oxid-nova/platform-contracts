<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Each operation declares the error responses that the platform gives before the operation runs (sprint 09,
 * story H-7): 400 for a request that the platform cannot read and 401 for a caller that it does not know;
 * with a scope also 403 for a caller without the scope. The body is a problem details object.
 * An operation with a request body also declares 413 (the body is above the limit of the platform), and an
 * operation with an idempotency key also 422 (the key is not valid, or it belongs to another request).
 */
final class ErrorResponsesTest extends TestCase
{
    private const string PROBLEM = '#/components/responses/Problem';

    /**
     * @param list<int> $statuses
     * @param array<mixed> $responses
     */
    #[DataProvider('operations')]
    public function testOperationDeclaresTheErrorResponsesOfThePlatform(array $statuses, array $responses): void
    {
        $missing = [];
        foreach ($statuses as $status) {
            $response = $responses[$status] ?? null;
            if (!is_array($response) || ($response['$ref'] ?? null) !== self::PROBLEM) {
                $missing[] = $status;
            }
        }

        self::assertSame([], $missing);
    }

    /**
     * @return iterable<string, array{list<int>, array<mixed>}>
     */
    public static function operations(): iterable
    {
        $document = (array) Yaml::parseFile(dirname(__DIR__, 2) . '/openapi/merchant-api.v1.yaml');
        $general = $document['security'] ?? [];
        foreach ((array) ($document['paths'] ?? []) as $methods) {
            foreach ((array) $methods as $operation) {
                if (!is_array($operation) || !is_string($operation['operationId'] ?? null)) {
                    continue;
                }
                $statuses = [
                    ...self::statusesFor((array) ($operation['security'] ?? $general)),
                    ...self::statusesOfTheRequest($operation),
                ];
                yield $operation['operationId'] => [$statuses, (array) ($operation['responses'] ?? [])];
            }
        }
    }

    /**
     * @param array<mixed> $security
     *
     * @return list<int>
     */
    private static function statusesFor(array $security): array
    {
        $schemes = array_merge(...array_map(static fn (mixed $entry): array => (array) $entry, [[], ...$security]));
        if ($schemes === []) {
            return [];
        }

        return array_key_exists('oauth', $schemes) ? [400, 401, 403] : [400, 401];
    }

    /**
     * @param array<mixed> $operation
     *
     * @return list<int>
     */
    private static function statusesOfTheRequest(array $operation): array
    {
        $parameters = array_column((array) ($operation['parameters'] ?? []), '$ref');
        $withKey = in_array('#/components/parameters/IdempotencyKey', $parameters, true);

        return [...(array_key_exists('requestBody', $operation) ? [413] : []), ...($withKey ? [422] : [])];
    }

    public function testEachOperationIsChecked(): void
    {
        $operations = iterator_to_array(self::operations());

        self::assertGreaterThan(25, count($operations));
        self::assertSame([], $operations['getHealth'][0]);
        self::assertSame([400, 401], $operations['createToken'][0]);
        self::assertSame([400, 401, 403, 422], $operations['enablePlugin'][0]);
        self::assertSame([400, 401, 403, 413, 422], $operations['registerPlugin'][0]);
        self::assertSame([400, 401, 413], $operations['createToken'][0]);
    }
}
