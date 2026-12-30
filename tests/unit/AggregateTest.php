<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

/**
 * @covers \JPI\Database\Query\Builder
 */
final class AggregateTest extends BaseTestCase {

    public function testAggregateHelpers(): void {
        foreach (["min", "max", "sum", "avg"] as $method) {
            $builder = $this->createBuilder();
            $this->assertSame($builder, $builder->$method("column_one"));
            $this->assertSameIgnoringNewlines(
                "SELECT " . strtoupper($method) . "(column_one) as $method FROM users;",
                $builder->getSelectQuery()
            );
        }
    }

    public function testAggregatesComposeWithQueryAndReturnResults(): void {
        $database = $this->createDatabase();
        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT 1 as marker,MIN(DISTINCT users.age) as youngest,MAX(users.age) as max,SUM(orders.total) as total
FROM users
INNER JOIN orders ON users.id = orders.user_id
WHERE status = :status
ORDER BY youngest ASC
LIMIT 1;"),
                $this->equalTo(["status" => "active"])
            )
            ->willReturn(["marker" => 1, "youngest" => 0, "max" => 42, "total" => null])
        ;

        $result = $this->createBuilder($database)
            ->column("1", "marker")
            ->min("DISTINCT users.age", "youngest")
            ->max("users.age")
            ->aggregate("sum", "orders.total", "total")
            ->join("orders", "users.id = orders.user_id")
            ->where("status", "=", "active")
            ->orderBy("youngest")
            ->limit(1)
            ->select();

        $this->assertSame(0, $result["youngest"]);
        $this->assertSame(42, $result["max"]);
        $this->assertNull($result["total"]);
    }

    public function testCustomAggregateDefaultAlias(): void {
        $builder = $this->createBuilder()->aggregate("GROUP_CONCAT", "DISTINCT status");
        $this->assertSameIgnoringNewlines(
            "SELECT GROUP_CONCAT(DISTINCT status) as group_concat FROM users;",
            $builder->getSelectQuery()
        );
    }
}
