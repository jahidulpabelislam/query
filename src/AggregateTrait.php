<?php

declare(strict_types=1);

namespace JPI\Database\Query;

trait AggregateTrait {

    abstract public function column(string $column, ?string $alias = null): static;

    public function aggregate(string $function, string $column, ?string $alias = null): static {
        return $this->column(strtoupper($function) . "($column)", $alias ?? strtolower($function));
    }

    public function min(string $column, ?string $alias = null): static {
        return $this->aggregate("min", $column, $alias);
    }

    public function max(string $column, ?string $alias = null): static {
        return $this->aggregate("max", $column, $alias);
    }

    public function sum(string $column, ?string $alias = null): static {
        return $this->aggregate("sum", $column, $alias);
    }

    public function avg(string $column, ?string $alias = null): static {
        return $this->aggregate("avg", $column, $alias);
    }
}
