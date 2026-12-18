<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Api\MerchantApi;
use PHPUnit\Framework\TestCase;

/**
 * The audit log can be exported (sprint 09, story H-3; architecture document, section 16.3.3 rule 13; owner
 * decision 2026-12-18): one JSON object for each line, with identifiers only. The operation has its own scope.
 */
final class AuditExportTest extends TestCase
{
    public function testExportIsAnOperationWithItsOwnScope(): void
    {
        $api = MerchantApi::version1();
        $operation = $api->operation('exportAuditLog');

        self::assertSame(['GET', '/audit-log'], [strtoupper($operation->method), $operation->path]);
        self::assertSame(['audit:read'], $operation->scopes);
        self::assertContains('audit:read', $api->scopes());
    }

    public function testLineOfTheExportIsAnAuditEntry(): void
    {
        $entry = (object) [
            'request_id' => bin2hex(random_bytes(16)),
            'client_id' => 'erp',
            'token_id' => bin2hex(random_bytes(16)),
            'operation' => 'enablePlugin',
            'plugin_id' => bin2hex(random_bytes(16)),
            'status' => 200,
            'occurred_at' => '2026-12-18T10:00:00+00:00',
        ];

        self::assertSame([], MerchantApi::version1()->responseErrors('exportAuditLog', 200, $entry));
    }

    /**
     * A call that the platform refused before it knew the caller has no client, no token and no operation.
     */
    public function testEntryOfAnUnknownCallerIsValid(): void
    {
        $entry = (object) [
            'request_id' => bin2hex(random_bytes(16)),
            'client_id' => null,
            'token_id' => null,
            'operation' => null,
            'plugin_id' => null,
            'status' => 401,
            'occurred_at' => '2026-12-18T10:00:00+00:00',
        ];

        self::assertSame([], MerchantApi::version1()->responseErrors('exportAuditLog', 200, $entry));
    }

    /**
     * A change of the operator is no API call: the operation is the name of the command, the status is 0.
     */
    public function testEntryOfAnOperatorCommandIsValid(): void
    {
        $entry = (object) [
            'request_id' => bin2hex(random_bytes(16)),
            'client_id' => 'erp',
            'token_id' => null,
            'operation' => 'client:disable',
            'plugin_id' => null,
            'status' => 0,
            'occurred_at' => '2026-12-18T10:00:00+00:00',
        ];

        self::assertSame([], MerchantApi::version1()->responseErrors('exportAuditLog', 200, $entry));
    }

    public function testEntryWithoutATimeIsNotValid(): void
    {
        $entry = (object) ['request_id' => bin2hex(random_bytes(16)), 'status' => 200];

        self::assertNotSame([], MerchantApi::version1()->responseErrors('exportAuditLog', 200, $entry));
    }
}
