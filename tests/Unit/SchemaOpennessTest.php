<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Tests\Support\Contracts;
use OxidNova\PlatformContracts\Tests\Support\SchemaWalker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Owner decision of 2026-12-16: a schema for data that the platform sends is open, so that a new optional
 * field is a compatible change. A schema for data that the platform only receives is closed, so that an
 * unknown field is an error.
 */
final class SchemaOpennessTest extends TestCase
{
    /** Bulk schemas for data that the platform sends. Each other bulk schema is an import record. */
    private const array SENT_BULK_SCHEMAS = [
        'schemas/bulk/job.v1.json',
        'schemas/bulk/error-report-line.v1.json',
        'schemas/bulk/orders.export.v1.json',
    ];

    #[DataProvider('sentSchemas')]
    public function testSchemaThatThePlatformSendsIsOpen(string $path): void
    {
        $closed = [];
        foreach (SchemaWalker::subschemas(Contracts::document($path)) as $pointer => $schema) {
            if (($schema->additionalProperties ?? null) === false) {
                $closed[] = $pointer === '' ? '(root)' : $pointer;
            }
        }

        self::assertSame([], $closed);
    }

    #[DataProvider('receivedSchemas')]
    public function testSchemaThatThePlatformReceivesIsClosed(string $path): void
    {
        self::assertFalse(Contracts::document($path)->additionalProperties ?? null);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sentSchemas(): array
    {
        return array_filter(Contracts::schemaFiles(), self::isSent(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function receivedSchemas(): array
    {
        return array_diff_key(Contracts::schemaFiles(), self::sentSchemas());
    }

    private static function isSent(string $path): bool
    {
        return str_starts_with($path, 'schemas/common/')
            || str_starts_with($path, 'schemas/events/')
            || str_starts_with($path, 'schemas/audit/')
            || str_ends_with($path, '.request.json')
            || in_array($path, self::SENT_BULK_SCHEMAS, true);
    }
}
