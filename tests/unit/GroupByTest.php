<?php

declare(strict_types=1);

namespace JPI\Database\Query\Tests\Unit;

use JPI\Database\Query\Result\PaginatedCollection;

/**
 * @covers \JPI\Database\Query\Builder
 */
final class GroupByTest extends BaseTestCase {

    public function testGroupByInSelect(): void {
        $builder = $this->createBuilder()
            ->column("status")
            ->column("COUNT(*)", "total")
            ->join("orders", "users.id = orders.user_id")
            ->where("active", "=", 1)
            ->groupBy("status")
            ->groupBy("orders.type")
            ->orderBy("status")
            ->limit(10, 2);

        $this->assertSameIgnoringNewlines(
            "SELECT status,COUNT(*) as total
FROM users
INNER JOIN orders ON users.id = orders.user_id
WHERE active = :active
GROUP BY status, orders.type
ORDER BY status ASC
LIMIT 10 OFFSET 10;",
            $builder->getSelectQuery()
        );
        $this->assertSame(["active" => 1], $builder->getParams());
    }

    public function testGroupByOnCloneDoesNotChangeOriginal(): void {
        $builder = $this->createBuilder()->groupBy("status");
        $clone = (clone $builder)->groupBy("type");

        $this->assertSameIgnoringNewlines("SELECT * FROM users GROUP BY status;", $builder->getSelectQuery());
        $this->assertSameIgnoringNewlines("SELECT * FROM users GROUP BY status, type;", $clone->getSelectQuery());
    }

    public function testGroupedCountCountsGroups(): void {
        $database = $this->createDatabase();
        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(*) as count FROM (SELECT status as state,COUNT(*) as total
FROM users
WHERE active = :active
GROUP BY state) as grouped_query;"),
                $this->equalTo(["active" => 1])
            )
            ->willReturn(["count" => 3])
        ;

        $builder = $this->createBuilder($database)
            ->column("status", "state")
            ->column("COUNT(*)", "total")
            ->where("active", "=", 1)
            ->groupBy("state")
            ->orderBy("state")
            ->limit(2, 2);

        $this->assertSame(3, $builder->count());
        $this->assertStringContainsString("ORDER BY state ASC", $builder->getSelectQuery());
        $this->assertStringContainsString("LIMIT 2 OFFSET 2", $builder->getSelectQuery());
    }

    public function testGroupedPaginationCountsAllGroups(): void {
        $database = $this->createDatabase();
        $database->expects($this->once())
            ->method("selectAll")
            ->willReturn([["status" => "active"], ["status" => "inactive"]])
        ;
        $database->expects($this->once())
            ->method("selectFirst")
            ->with(
                $this->equalToIgnoringNewlines("SELECT COUNT(*) as count FROM (SELECT status
FROM users
GROUP BY status) as grouped_query;"),
                $this->equalTo([])
            )
            ->willReturn(["count" => 3])
        ;

        $result = $this->createBuilder($database)
            ->column("status")
            ->groupBy("status")
            ->limit(2)
            ->select();

        $this->assertInstanceOf(PaginatedCollection::class, $result);
    }
}
