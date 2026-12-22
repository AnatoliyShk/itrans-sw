<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use PHPUnit\Framework\TestCase;

final class IntegrationScriptTest extends TestCase
{
    public function testShowsEveryOutcome(): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../examples/integration.php') . ' 2>&1', $lines, $exitCode);
        $output = implode("\n", $lines);

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('[VALID]    doc-1', $output);
        self::assertStringContainsString('[INVALID]  doc-2', $output);
        self::assertStringContainsString('[REJECTED] doc-5', $output);
    }
}
