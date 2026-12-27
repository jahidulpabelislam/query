<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

use JPI\Database;
use JPI\Database\Query\Builder;
use PHPUnit\Framework\Constraint\Callback;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {

    private static function normalizeNewlines(string $value): string {
        return str_replace(["\r\n", "\r", "\n"], " ", $value);
    }

    protected function assertSameIgnoringNewlines(string $expected, string $actual): void {
        $this->assertSame(self::normalizeNewlines($expected), self::normalizeNewlines($actual));
    }

    protected function equalToIgnoringNewlines(string $expected): Callback {
        return $this->callback(
            static fn ($actual): bool => is_string($actual)
                && self::normalizeNewlines($expected) === self::normalizeNewlines($actual)
        );
    }

    protected function createDatabase(): (Database&MockObject)|(Database&Stub) {
        return $this->createMock(Database::class);
    }

    protected function createBuilder(?Database $database = null): Builder {
        return new Builder($database ?: $this->createDatabase(), "users");
    }
}
