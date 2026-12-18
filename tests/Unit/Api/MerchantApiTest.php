<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit\Api;

use OxidNova\PlatformContracts\Api\ContractMismatch;
use OxidNova\PlatformContracts\Api\MerchantApi;
use OxidNova\PlatformContracts\Api\SchemaError;
use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The reader of the OpenAPI file that the kernel and the tests of other packages use.
 */
final class MerchantApiTest extends TestCase
{
    private const array PLUGIN = [
        'name' => 'acme/erp-connector',
        'version' => '1.2.0',
        'base_url' => 'https://merchant.internal:8443',
        'manifest' => [
            'api' => 'v1',
            'scopes' => ['orders:read'],
            'events' => ['order.placed@1'],
            'hooks' => [['hook' => 'pricing.line_items.calculate@1', 'endpoint' => '/hooks/pricing']],
        ],
    ];

    public function testEachOperationOfThePathsIsKnown(): void
    {
        $paths = json_encode(Contracts::document(Contracts::OPENAPI)->paths, JSON_THROW_ON_ERROR);

        self::assertCount(substr_count($paths, '"operationId":'), MerchantApi::version1()->operations());
    }

    public function testAWebhookIsNotAnOperationOfTheApi(): void
    {
        self::assertArrayNotHasKey('deliverEvent', MerchantApi::version1()->operations());
    }

    public function testOperationWithoutSecurityNeedsNoCertificateAndNoToken(): void
    {
        $health = MerchantApi::version1()->operation('getHealth');

        self::assertSame(['GET', '/health'], [$health->method, $health->path]);
        self::assertFalse($health->needsClientCertificate);
        self::assertFalse($health->needsToken);
        self::assertSame([], $health->scopes);
    }

    public function testTokenOperationNeedsTheCertificateOnly(): void
    {
        $token = MerchantApi::version1()->operation('createToken');

        self::assertSame(['POST', '/oauth/token'], [$token->method, $token->path]);
        self::assertTrue($token->needsClientCertificate);
        self::assertFalse($token->needsToken);
    }

    public function testProtectedOperationNamesItsScopes(): void
    {
        $register = MerchantApi::version1()->operation('registerPlugin');

        self::assertTrue($register->needsClientCertificate);
        self::assertTrue($register->needsToken);
        self::assertSame(['plugins:write'], $register->scopes);
    }

    public function testScopesOfTheContractAreKnown(): void
    {
        $scopes = MerchantApi::version1()->scopes();

        self::assertContains('plugins:read', $scopes);
        self::assertContains('plugins:write', $scopes);
        self::assertNotContains('plugins:invented', $scopes);
    }

    public function testUnknownOperationIsAMismatch(): void
    {
        $this->expectException(ContractMismatch::class);

        MerchantApi::version1()->operation('noSuchOperation');
    }

    public function testValidResponseHasNoErrors(): void
    {
        $health = ['status' => 'healthy', 'kernel_version' => '0.1.0', 'api_versions' => ['v1']];

        self::assertSame([], MerchantApi::version1()->responseErrors('getHealth', 200, $health));
    }

    public function testInvalidResponseNamesTheField(): void
    {
        $errors = MerchantApi::version1()->responseErrors('getHealth', 200, ['status' => 'fine']);

        self::assertContains('/status', array_map(static fn (SchemaError $error): string => $error->pointer, $errors));
    }

    public function testResponseSchemaThatPointsToAComponentAndToASchemaFileIsResolved(): void
    {
        $plugin = self::PLUGIN + ['id' => 'plg_1', 'state' => 'installed'];

        $api = MerchantApi::version1();

        self::assertSame([], $api->responseErrors('registerPlugin', 201, $plugin));
        self::assertNotSame([], $api->responseErrors('registerPlugin', 201, ['state' => 'gone'] + $plugin));
    }

    public function testOperationWithAPathParameterIsChecked(): void
    {
        $api = MerchantApi::version1();
        $plugin = self::PLUGIN + ['id' => 'plg_1', 'state' => 'installed'];

        self::assertSame([], $api->responseErrors('getPlugin', 200, $plugin));
        self::assertNotSame([], $api->responseErrors('getPlugin', 200, ['id' => 7]));
    }

    public function testResponseThatPointsToTheSharedProblemResponseIsResolved(): void
    {
        $problem = ['type' => 'about:blank', 'title' => 'Unauthorized', 'status' => 401];

        self::assertSame([], MerchantApi::version1()->responseErrors('createToken', 401, $problem));
        self::assertNotSame([], MerchantApi::version1()->responseErrors('createToken', 401, ['status' => 'no']));
    }

    /**
     * A state change that the plugin state machine refuses is a conflict (section 9.6.2).
     */
    #[DataProvider('refusalsOfPluginOperations')]
    public function testPluginOperationDeclaresItsRefusalAsProblemDetails(string $operationId, int $status): void
    {
        $problem = ['type' => 'about:blank', 'title' => 'Refused', 'status' => $status];

        self::assertSame([], MerchantApi::version1()->responseErrors($operationId, $status, $problem));
        self::assertNotSame([], MerchantApi::version1()->responseErrors($operationId, $status, ['status' => 'no']));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function refusalsOfPluginOperations(): iterable
    {
        yield 'enable: conflict' => ['enablePlugin', 409];
        yield 'disable: conflict' => ['disablePlugin', 409];
        yield 'uninstall: conflict' => ['uninstallPlugin', 409];
        foreach (['getPlugin', 'enablePlugin', 'disablePlugin', 'uninstallPlugin'] as $operationId) {
            yield $operationId . ': unknown plugin' => [$operationId, 404];
        }
    }

    public function testStatusThatTheOperationDoesNotDeclareIsAMismatch(): void
    {
        $this->expectException(ContractMismatch::class);

        MerchantApi::version1()->responseErrors('registerPlugin', 204, []);
    }

    public function testValidRequestHasNoErrors(): void
    {
        $errors = MerchantApi::version1()->requestErrors('registerPlugin', 'application/json', self::PLUGIN);

        self::assertSame([], $errors);
    }

    public function testRequestWithAHookThatTheManifestSchemaDoesNotKnowNamesTheField(): void
    {
        $plugin = self::PLUGIN;
        $plugin['manifest']['hooks'] = [['hook' => 'orders.invented@1', 'endpoint' => '/hooks/x']];

        $errors = MerchantApi::version1()->requestErrors('registerPlugin', 'application/json', $plugin);

        self::assertContains(
            '/manifest/hooks/0/hook',
            array_map(static fn (SchemaError $error): string => $error->pointer, $errors),
        );
    }

    public function testRequestWithAnUnknownFieldIsRefused(): void
    {
        $plugin = self::PLUGIN + ['unknown_field' => 1];

        $errors = MerchantApi::version1()->requestErrors('registerPlugin', 'application/json', $plugin);

        self::assertNotSame([], $errors);
    }

    public function testFormRequestIsCheckedAgainstItsOwnMediaType(): void
    {
        $api = MerchantApi::version1();
        $form = ['grant_type' => 'client_credentials', 'client_id' => 'operator'];

        self::assertSame([], $api->requestErrors('createToken', 'application/x-www-form-urlencoded', $form));
        self::assertNotSame(
            [],
            $api->requestErrors('createToken', 'application/x-www-form-urlencoded', ['grant_type' => 'password']),
        );
    }

    public function testProblemDetailsAreCheckedAgainstTheSharedErrorSchema(): void
    {
        $problem = ['type' => 'about:blank', 'title' => 'Forbidden', 'status' => 403];

        self::assertSame([], MerchantApi::version1()->problemErrors($problem));
        self::assertNotSame([], MerchantApi::version1()->problemErrors(['title' => 7]));
    }
}
