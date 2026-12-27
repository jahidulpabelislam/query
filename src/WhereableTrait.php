<?php

declare(strict_types=1);

namespace JPI\Database\Query;

use InvalidArgumentException;
use JPI\Database\Query\Clause\Where\Condition;
use Stringable;

/**
 * Assumes this is used in a class implementing ArrayAccess where the items are the expressions.
 */
trait WhereableTrait {

    abstract public function param(string $key, Stringable|string|int|float|null $value): static;

    abstract public function params(array $params): static;

    /**
     * @throws InvalidArgumentException If value is invalid for the operator
     */
    public function where(
        Stringable|string $columnOrExpression,
        ?string $operator = null,
        Builder|Stringable|string|int|float|array|null $valueOrPlaceholder = null
    ): static {
        if ($operator === null && $valueOrPlaceholder === null) {
            if ($columnOrExpression instanceof Condition) {
                $this->params($columnOrExpression->getParams());
            }
            $this[] = $columnOrExpression;
            return $this;
        }

        $keyword = strtoupper(preg_replace("/\s+/", " ", trim((string)$operator)));

        if ($keyword === "BETWEEN") {
            if (!is_array($valueOrPlaceholder) || array_keys($valueOrPlaceholder) !== [0, 1]) {
                throw new InvalidArgumentException("Value passed to where() must be an array of 2 values for BETWEEN.");
            }

            $this->param("{$columnOrExpression}_1", $valueOrPlaceholder[0]);
            $this->param("{$columnOrExpression}_2", $valueOrPlaceholder[1]);
            $this[] = "$columnOrExpression BETWEEN :{$columnOrExpression}_1 AND :{$columnOrExpression}_2";
            return $this;
        }

        if ($valueOrPlaceholder === []) {
            throw new InvalidArgumentException("Array passed to where() cannot be empty.");
        }

        $isIn = in_array($keyword, ["IN", "NOT IN"], true);
        if ($isIn && !is_array($valueOrPlaceholder) && !$valueOrPlaceholder instanceof Builder) {
            throw new InvalidArgumentException("Value passed to where() must be an array or a Builder for IN and NOT IN.");
        }

        // An array without an operator defaults to IN
        if ($keyword !== "" && !$isIn && is_array($valueOrPlaceholder)) {
            throw new InvalidArgumentException("Array passed to where() can only be used with IN, NOT IN or BETWEEN.");
        }

        if (is_array($valueOrPlaceholder) && count($valueOrPlaceholder) === 1) {
            $operator = $keyword === "NOT IN" ? "<>" : "=";
            $valueOrPlaceholder = reset($valueOrPlaceholder);
        }

        // If value is a builder, assume we want the SELECT
        if ($valueOrPlaceholder instanceof Builder) {
            $this->params($valueOrPlaceholder->getParams()); // Need to propagate params
            $valueOrPlaceholder = "(" . rtrim($valueOrPlaceholder->getSelectQuery(), ";") . ")";
        }
        else if (is_array($valueOrPlaceholder)) {
            $operator = $operator ?: "IN";
            $ins = [];
            foreach ($valueOrPlaceholder as $i => $value) {
                $key = "{$columnOrExpression}_" . ($i + 1);
                $ins[] = ":$key";
                $this->param($key, $value);
            }
            $valueOrPlaceholder = "(" . implode(", ", $ins) . ")";
        }
        else if (
            $valueOrPlaceholder !== null
            && (
                !is_string($valueOrPlaceholder)
                || !isset($valueOrPlaceholder[0])
                || $valueOrPlaceholder[0] !== ":"
            )
        ) {
            $this->param($columnOrExpression, $valueOrPlaceholder);
            $valueOrPlaceholder = ":$columnOrExpression";
        }

        $this[] = trim("$columnOrExpression $operator $valueOrPlaceholder", " ");
        return $this;
    }
}
