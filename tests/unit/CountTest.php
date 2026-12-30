<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

use JPI\Database\Query\Builder;

/**
 * Check the SQL generated
 *
 * @covers \JPI\Database\Query\Builder::count
 * @covers \JPI\Database\Query\Clause\Where
 * @covers \JPI\Database\Query\Clause\Where\AndCondition
 * @covers \JPI\Database\Query\DelegatedParamableTrait
 * @covers \JPI\Database\Query\ParamableTrait
 * @covers \JPI\Database\Query\WhereableTrait
 */
final class CountTest extends BaseTestCase {

    public function testBasic(): void {
        $database = $this->createDatabase();

        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(*) as count FROM users LIMIT 1;"),
                $this->equalTo([])
            )
            ->willReturn(["count" => 1])
        ;

        $this->createBuilder($database)->count();
    }

    public function testWithColumn(): void {
        $database = $this->createDatabase();

        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(id) as count FROM users LIMIT 1;"),
                $this->equalTo([])
            )
            ->willReturn(["count" => 1])
        ;

        $this->createBuilder($database)->count("id");
    }

    public function testWithWhere(): void {
        $database = $this->createDatabase();

        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(*) as count
FROM users
WHERE status = :status
LIMIT 1;"),
                $this->equalTo([
                    "status" => "active",
                ])
            )
            ->willReturn(["count" => 1])
        ;

        $this->createBuilder($database)
            ->where("status", "=", "active")
            ->count();
    }

    public function testDelegatesToAggregateAndResetsSelection(): void {
        $database = $this->createDatabase();
        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(DISTINCT id) as count
FROM users
WHERE status = :status
LIMIT 1;"),
                $this->equalTo(["status" => "active"])
            )
            ->willReturn(["count" => "2"])
        ;

        $builder = new class ($database, "users") extends Builder {
            public array $aggregateArguments = [];

            public function aggregate(string $function, string $column, ?string $alias = null): static {
                $this->aggregateArguments = [$function, $column, $alias];
                return parent::aggregate($function, $column, $alias);
            }
        };

        $count = $builder->column("name")
            ->where("status", "=", "active")
            ->orderBy("name")
            ->limit(10, 3)
            ->count("DISTINCT id");

        $this->assertSame(["count", "DISTINCT id", "count"], $builder->aggregateArguments);
        $this->assertSame(2, $count);
    }
}
