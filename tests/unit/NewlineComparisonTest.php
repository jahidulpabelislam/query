<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

use PHPUnit\Framework\ExpectationFailedException;

final class NewlineComparisonTest extends BaseTestCase {

    public function testAssertionIgnoresNewlineStyles(): void {
        $this->assertSameIgnoringNewlines("SELECT * FROM users WHERE id = :id", "SELECT *\r\nFROM users\rWHERE id = :id");
        $this->assertSameIgnoringNewlines("SELECT *\nFROM users", "SELECT * FROM users");
    }

    public function testAssertionStillRejectsDifferentSql(): void {
        $this->expectException(ExpectationFailedException::class);
        $this->assertSameIgnoringNewlines("SELECT id FROM users", "SELECT name\nFROM users");
    }

    public function testConstraintIgnoresNewlinesButNotOtherDifferences(): void {
        $constraint = $this->equalToIgnoringNewlines("SELECT * FROM users");

        $this->assertTrue($constraint->evaluate("SELECT *\r\nFROM users", "", true));
        $this->assertFalse($constraint->evaluate("SELECT id\nFROM users", "", true));
        $this->assertFalse($constraint->evaluate("SELECT *  FROM users", "", true));
        $this->assertFalse($constraint->evaluate(null, "", true));
    }
}
