<?php

namespace Database\Migrations\Support;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use LogicException;

final class CheckedTable
{
    /** @param array<string, string> $checks */
    public static function create(string $table, Closure $define, array $checks): void
    {
        $connection = Schema::getConnection();
        $blueprint = new Blueprint($connection, $table);
        $blueprint->create();
        $define($blueprint);
        $statements = $blueprint->toSql();

        // SQLite requires table checks in CREATE TABLE. Use the same definition for both drivers.
        $create = array_shift($statements);
        $end = strrpos($create, ')');
        if ($end === false || ! str_starts_with($create, 'create table ')) {
            throw new LogicException('Expected a CREATE TABLE definition.');
        }

        $clauses = '';
        foreach ($checks as $name => $expression) {
            $clauses .= ", constraint {$name} check ({$expression})";
        }

        $connection->statement(substr_replace($create, $clauses, $end, 0));
        foreach ($statements as $statement) {
            $connection->statement($statement);
        }
    }
}
