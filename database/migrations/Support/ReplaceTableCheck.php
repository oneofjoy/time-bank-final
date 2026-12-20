<?php

namespace Database\Migrations\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ReplaceTableCheck
{
    public static function run(string $table, string $oldName, string $oldCheck, string $name, string $check): void
    {
        $connection = DB::connection();
        $clause = "constraint {$name} check ({$check})";

        if ($connection->getDriverName() !== 'sqlite') {
            $drop = $connection->isMaria() ? 'drop constraint' : 'drop check';
            $connection->statement("alter table {$table} add {$clause}, {$drop} {$oldName}");

            return;
        }

        // SQLite cannot alter a table check directly. Copy the table with its other constraints intact.
        $foreignKeys = $connection->scalar('pragma foreign_keys');
        $connection->statement('pragma foreign_keys = off');
        try {
            $connection->transaction(function () use ($connection, $table, $oldName, $oldCheck, $clause): void {
                self::copyTable($connection, $table, "constraint {$oldName} check ({$oldCheck})", $clause);
                if ($connection->select('pragma foreign_key_check') !== []) {
                    throw new LogicException('Foreign key validation failed after rebuilding '.$table.'.');
                }
            });
        } finally {
            if ($foreignKeys) {
                $connection->statement('pragma foreign_keys = on');
            }
        }
    }

    private static function copyTable(Connection $connection, string $table, string $oldClause, string $clause): void
    {
        $temporary = '__timebank_'.$table;
        $create = $connection->scalar("select sql from sqlite_schema where type = 'table' and name = ?", [$table]);
        $tokens = array_map(fn (string $token): string => preg_quote($token, '~'), preg_split('/\s+/', $oldClause));
        $create = preg_replace('~'.implode('\s+', $tokens).'~i', $clause, $create, 1, $matched);
        if ($matched !== 1 || ! preg_match('/^create table "'.preg_quote($table, '/').'" /i', $create)) {
            throw new LogicException('Could not locate the original check definition for '.$table.'.');
        }

        $objects = $connection->select("select sql from sqlite_schema where tbl_name = ? and type in ('index', 'trigger') and sql is not null", [$table]);
        $columns = array_filter($connection->select('pragma table_xinfo("'.$table.'")'), fn (object $column): bool => (int) $column->hidden === 0);
        $columns = implode(', ', array_map(fn (object $column): string => '"'.str_replace('"', '""', $column->name).'"', $columns));
        $sequence = $connection->table('sqlite_sequence')->where('name', $table)->value('seq');

        $connection->statement('create table "'.$temporary.'"'.substr($create, strlen('create table "'.$table.'"')));
        $connection->statement("insert into \"{$temporary}\" ({$columns}) select {$columns} from \"{$table}\"");
        $connection->statement('drop table "'.$table.'"');
        $connection->statement('alter table "'.$temporary.'" rename to "'.$table.'"');
        foreach ($objects as $object) {
            $connection->statement($object->sql);
        }
        if ($sequence !== null) {
            $connection->table('sqlite_sequence')->updateOrInsert(['name' => $table], ['seq' => $sequence]);
        }
    }
}
