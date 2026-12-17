<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Since release 1.0.0 a release tag exists. A clone without tags has nothing to compare with: the check
 * must fail and must not report "no breaking change" (requirements review after sprint 05, finding F-6).
 */
final class BreakingCheckWithoutReleaseTest extends TestCase
{
    public function testCloneWithoutAReleaseTagFailsTheCheck(): void
    {
        $repository = sys_get_temp_dir() . '/contracts-no-tag-' . bin2hex(random_bytes(6));
        mkdir($repository);
        exec('git init --quiet ' . escapeshellarg($repository));
        $script = dirname(__DIR__, 2) . '/bin/contracts-breaking';

        exec('cd ' . escapeshellarg($repository) . ' && sh ' . escapeshellarg($script) . ' 2>&1', $lines, $exitCode);
        $output = implode("\n", $lines);

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('Status: NO RELEASE TAG', $output);
        self::assertStringNotContainsString('NO BREAKING CHANGE', $output);
    }
}
