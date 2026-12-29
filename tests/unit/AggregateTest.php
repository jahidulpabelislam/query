<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

/**
 * @covers \JPI\Database\Query\Builder
 */
final class AggregateTest extends BaseTestCase {

    public function testAggregateActions(): void {
        foreach ([
            ["min", "MIN", "2024-01-01"],
            ["max", "MAX", 42],
            ["sum", "SUM", "12.50"],
            ["avg", "AVG", 3.5],
        ] as [$method, $function, $value]) {
            $database = $this->createDatabase();
            $database->expects($this->once())
                ->method("selectFirst")
                ->with(
                    $this->equalToIgnoringNewlines("SELECT $function(column_one) as $method FROM users LIMIT 1;"),
                    $this->equalTo([])
                )
                ->willReturn([$method => $value])
            ;

            $this->assertSame($value, $this->createBuilder($database)->$method("column_one"));
        }
    }

    public function testAggregateWithFiltersAndExistingSelection(): void {
        $database = $this->createDatabase();
        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT MIN(DISTINCT users.age) as min
FROM users
INNER JOIN orders ON users.id = orders.user_id
WHERE status = :status
LIMIT 1;"),
                $this->equalTo(["status" => "active"])
            )
            ->willReturn(["min" => 0])
        ;

        $result = $this->createBuilder($database)
            ->column("name")
            ->join("orders", "users.id = orders.user_id")
            ->where("status", "=", "active")
            ->orderBy("name")
            ->limit(10, 3)
            ->min("DISTINCT users.age");

        $this->assertSame(0, $result);
    }

    public function testNullAggregate(): void {
        foreach (["min", "max", "sum", "avg"] as $method) {
            $database = $this->createDatabase();
            $database->expects($this->once())
                ->method("selectFirst")
                ->willReturn([$method => null])
            ;

            $this->assertNull($this->createBuilder($database)->$method("column_one"));
        }
    }
}
