<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Api\MerchantApi;
use OxidNova\PlatformContracts\Api\SchemaError;
use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The delivery of an event to a merchant application is a contract (owner decisions 2026-12-18): the
 * address is in the registration, the request is a webhook of the OpenAPI file, and the health response
 * reports the delivery.
 */
final class EventDeliveryContractTest extends TestCase
{
    private const string MANIFEST = Contracts::BASE_URI . 'schemas/plugin/manifest.v1.json';

    public function testRegistrationNamesThePathThatReceivesEvents(): void
    {
        $api = MerchantApi::version1();

        self::assertSame([], $api->requestErrors('registerPlugin', 'application/json', self::registration('/events')));
    }

    public function testEventsEndpointIsAPath(): void
    {
        $registration = self::registration('https://merchant.example/events');
        $errors = MerchantApi::version1()->requestErrors('registerPlugin', 'application/json', $registration);

        $pointers = array_map(static fn (SchemaError $error): string => $error->pointer, $errors);

        self::assertSame(['/events_endpoint'], $pointers);
    }

    public function testPluginResponseNamesThePath(): void
    {
        $properties = ['components', 'schemas', 'Plugin', 'properties'];
        $plugin = self::node(Contracts::document(Contracts::OPENAPI), $properties);

        self::assertObjectHasProperty('events_endpoint', $plugin);
    }

    /**
     * The manifest is closed and the platform returns it in each plugin response: a new field in it is a
     * breaking change (owner decision 2026-12-18).
     */
    public function testTheManifestDoesNotHoldTheAddress(): void
    {
        $manifest = (object) ['api' => 'v1', 'events_endpoint' => '/events'];

        self::assertNotSame('', Contracts::violations($manifest, self::MANIFEST));
    }

    public function testDeliveryRequestIsAWebhookWithTheEventEnvelopeAndASignature(): void
    {
        $delivery = self::node(Contracts::document(Contracts::OPENAPI), ['webhooks', 'eventDelivery', 'post']);
        $body = self::node($delivery, ['requestBody', 'content', 'application/json', 'schema']);
        $signature = null;
        foreach ((array) ($delivery->parameters ?? []) as $parameter) {
            self::assertInstanceOf(stdClass::class, $parameter);
            $signature = ($parameter->name ?? null) === 'X-Platform-Signature' ? $parameter : $signature;
        }

        self::assertSame('../schemas/common/event-envelope.json', $body->{'$ref'} ?? null);
        self::assertInstanceOf(stdClass::class, $signature);
        self::assertTrue($signature->required ?? null);
        self::assertSame('^sha256=[0-9a-f]{64}$', self::node($signature, ['schema'])->pattern ?? null);
        self::assertObjectHasProperty('2XX', self::node($delivery, ['responses']));
    }

    public function testHealthResponseReportsTheDelivery(): void
    {
        $response = ['paths', '/health', 'get', 'responses', '200', 'content', 'application/json', 'schema'];
        $path = [...$response, 'properties', 'delivery', 'properties'];
        $metrics = self::node(Contracts::document(Contracts::OPENAPI), $path);

        self::assertSame(['lag_seconds', 'dead_events'], array_keys(get_object_vars($metrics)));
    }

    private static function registration(string $eventsEndpoint): stdClass
    {
        return (object) [
            'name' => 'acme/erp-connector',
            'version' => '1.0.0',
            'base_url' => 'https://merchant.internal:8443',
            'events_endpoint' => $eventsEndpoint,
            'manifest' => (object) ['api' => 'v1', 'events' => ['order.created@1']],
        ];
    }

    /**
     * @param list<string> $path
     */
    private static function node(stdClass $document, array $path): stdClass
    {
        $node = $document;
        foreach ($path as $key) {
            $node = $node->{$key} ?? null;
            self::assertInstanceOf(stdClass::class, $node, 'The contract has no "' . $key . '".');
        }

        return $node;
    }
}
