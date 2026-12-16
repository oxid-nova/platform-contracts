<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Unit\Compatibility;

use OxidNova\PlatformContracts\Compatibility\DirectoryComparison;
use OxidNova\PlatformContracts\Compatibility\Violation;
use PHPUnit\Framework\TestCase;

/**
 * The compatibility check compares each schema file of the last release with the file of the same path.
 */
final class DirectoryComparisonTest extends TestCase
{
    private string $released;
    private string $current;

    protected function setUp(): void
    {
        $base = sys_get_temp_dir() . '/contracts-' . bin2hex(random_bytes(6));
        $this->released = $base . '/released';
        $this->current = $base . '/current';
        foreach ([$this->released, $this->current] as $directory) {
            self::write($directory . '/common/money.json', ['type' => 'object', 'required' => ['amount']]);
            self::write($directory . '/events/order.created.v1.json', ['type' => 'object']);
        }
    }

    public function testUnchangedDirectoryHasNoViolation(): void
    {
        self::assertSame([], $this->violations());
    }

    public function testNewFileIsCompatible(): void
    {
        self::write($this->current . '/events/order.created.v2.json', ['type' => 'object', 'required' => ['order']]);

        self::assertSame([], $this->violations());
    }

    public function testRemovedFileIsAViolation(): void
    {
        unlink($this->current . '/events/order.created.v1.json');

        self::assertSame(
            ['events/order.created.v1.json: file-removed: The released file is missing.'],
            $this->violations(),
        );
    }

    public function testBreakingChangeInAFileIsReportedWithItsPath(): void
    {
        self::write($this->current . '/common/money.json', ['type' => 'object', 'required' => ['amount', 'currency']]);

        self::assertSame(
            ['common/money.json#: required-added: "currency" is a new required property.'],
            $this->violations(),
        );
    }

    /**
     * @return list<string>
     */
    private function violations(): array
    {
        $violations = DirectoryComparison::ofSchemas()->compare($this->released, $this->current);

        return array_map(static fn (Violation $violation): string => (string) $violation, $violations);
    }

    /**
     * @param array<string, mixed> $schema
     */
    private static function write(string $file, array $schema): void
    {
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, json_encode($schema));
    }
}
