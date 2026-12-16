<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * The command that CI runs: exit code 0 for a compatible directory, 1 with one line for each violation.
 */
final class SchemaCompatibilityCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/contracts-command-' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/current/common', 0777, true);
        file_put_contents(
            $this->directory . '/current/common/money.json',
            (string) json_encode(['type' => 'object', 'required' => ['amount', 'currency']]),
        );
    }

    public function testThePackageIsCompatibleWithItself(): void
    {
        $schemas = dirname(__DIR__, 2) . '/schemas';

        [$exitCode, $output] = $this->command($schemas, $schemas);

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('compatible with the release', $output);
    }

    public function testBreakingChangeEndsWithExitCodeOne(): void
    {
        mkdir($this->directory . '/released/common', 0777, true);
        file_put_contents(
            $this->directory . '/released/common/money.json',
            (string) json_encode(['type' => 'object', 'required' => ['amount']]),
        );

        [$exitCode, $output] = $this->command($this->directory . '/released', $this->directory . '/current');

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('common/money.json#: required-added', $output);
    }

    public function testMissingDirectoryIsAUsageError(): void
    {
        [$exitCode] = $this->command($this->directory . '/nowhere', $this->directory . '/current');

        self::assertSame(2, $exitCode);
    }

    /**
     * @return array{int, string}
     */
    private function command(string $released, string $current): array
    {
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/bin/schema-compatibility', $released, $current];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $lines, $exitCode);

        return [$exitCode, implode("\n", $lines)];
    }
}
