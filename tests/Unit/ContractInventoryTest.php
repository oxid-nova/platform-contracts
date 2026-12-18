<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The inventory of Appendix B of the architecture document: each contract of the platform is a file
 * of this package (hard rule: no contract exists only in code or documentation).
 */
final class ContractInventoryTest extends TestCase
{
    private const array EVENTS = [
        'catalog.bulk_updated', 'customer.created', 'order.cancelled', 'order.created', 'order.status_changed',
        'payment.authorized', 'payment.captured', 'payment.failed', 'payment.refunded', 'payment.voided',
        'plugin.state_changed', 'stock.low',
    ];

    private const array HOOKS = [
        'checkout.address.validate', 'checkout.cart.validate', 'checkout.order.before_place',
        'checkout.payment.methods', 'checkout.payment.start', 'payment.capture', 'payment.refund', 'payment.void',
        'pricing.cart.discounts', 'pricing.line_items.calculate', 'pricing.shipping.rates', 'pricing.tax.calculate',
    ];

    private const array BULK = [
        'addresses', 'customers', 'error-report-line', 'job', 'orders.export', 'prices', 'products', 'stock',
    ];

    private const array SHARED_TYPES = [
        'address', 'customer-ref', 'error', 'event-envelope', 'field-error', 'hook-cart', 'hook-request-envelope',
        'localized-string', 'money', 'order-line-item', 'order', 'payment-status',
    ];

    #[DataProvider('contractFiles')]
    public function testContractFileExists(string $path): void
    {
        self::assertFileExists(dirname(__DIR__, 2) . '/' . $path);
    }

    public function testThePackageHoldsNoContractOutsideTheInventory(): void
    {
        $root = dirname(__DIR__, 2);
        $found = array_merge(
            (array) glob($root . '/openapi/*'),
            (array) glob($root . '/graphql/*'),
            (array) glob($root . '/schemas/*/*'),
        );
        $relative = array_map(static fn ($file): string => substr((string) $file, strlen($root) + 1), $found);
        sort($relative);
        $expected = array_keys(self::contractFiles());
        sort($expected);

        self::assertSame($expected, $relative);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function contractFiles(): array
    {
        $paths = ['openapi/merchant-api.v1.yaml', 'graphql/storefront.v1.graphql', 'schemas/plugin/manifest.v1.json'];
        $paths[] = 'schemas/audit/entry.v1.json';
        foreach (self::SHARED_TYPES as $name) {
            $paths[] = 'schemas/common/' . $name . '.json';
        }
        foreach (self::EVENTS as $name) {
            $paths[] = 'schemas/events/' . $name . '.v1.json';
        }
        foreach (self::HOOKS as $name) {
            $paths[] = 'schemas/hooks/' . $name . '.v1.request.json';
            $paths[] = 'schemas/hooks/' . $name . '.v1.response.json';
        }
        foreach (self::BULK as $name) {
            $paths[] = 'schemas/bulk/' . $name . '.v1.json';
        }

        return array_combine($paths, array_map(static fn (string $path): array => [$path], $paths));
    }
}
