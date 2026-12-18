<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use OxidNova\PlatformContracts\Tests\Support\Contracts;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The delivery of an event to a merchant application is a contract (owner decisions 2026-12-18): the
 * address is in the manifest, the request is a webhook of the OpenAPI file, and the health response
 * reports the delivery.
 */
final class EventDeliveryContractTest extends TestCase
{
    private const string MANIFEST = Contracts::BASE_URI . 'schemas/plugin/manifest.v1.json';

    public function testManifestNamesThePathThatReceivesEvents(): void
    {
        $manifest = (object) ['api' => 'v1', 'events' => ['order.created@1'], 'events_endpoint' => '/events'];

        self::assertSame('', Contracts::violations($manifest, self::MANIFEST));
    }

    public function testEventsEndpointIsAPath(): void
    {
        $manifest = (object) ['api' => 'v1', 'events_endpoint' => 'https://merchant.example/events'];

        self::assertNotSame('', Contracts::violations($manifest, self::MANIFEST));
    }

    public function testManifestWithoutEventsEndpointStaysValid(): void
    {
        $manifest = (object) ['api' => 'v1', 'events' => ['order.created@1']];

        self::assertSame('', Contracts::violations($manifest, self::MANIFEST));
    }

    public function testDeliveryRequestIsAWebhookWithTheEventEnvelopeAndASignature(): void
    {
        $delivery = self::node(Contracts::document(Contracts::OPENAPI), ['webhooks', 'eventDelivery', 'post']);
        $body = self::node($delivery, ['requestBody', 'content', 'application/json', 'schema']);
        $headers = [];
        foreach ((array) ($delivery->parameters ?? []) as $parameter) {
            self::assertInstanceOf(stdClass::class, $parameter);
            $headers[(string) $parameter->name] = $parameter;
        }

        self::assertSame('../schemas/common/event-envelope.json', $body->{'$ref'} ?? null);
        self::assertArrayHasKey('X-Platform-Signature', $headers);
        self::assertTrue($headers['X-Platform-Signature']->required ?? null);
        self::assertSame('^sha256=[0-9a-f]{64}$', $headers['X-Platform-Signature']->schema->pattern ?? null);
        self::assertObjectHasProperty('2XX', self::node($delivery, ['responses']));
    }

    public function testHealthResponseReportsTheDelivery(): void
    {
        $response = ['paths', '/health', 'get', 'responses', '200', 'content', 'application/json', 'schema'];
        $delivery = self::node(Contracts::document(Contracts::OPENAPI), [...$response, 'properties', 'delivery']);

        self::assertSame(['lag_seconds', 'dead_events'], array_keys(get_object_vars($delivery->properties)));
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
