<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameColumn('inspections', 'request_number', 'application_id', true);
        $table = Schema::connection('sibi')->hasTable('application_expedients')
            ? 'application_expedients'
            : 'request_requirements';

        $this->renameColumn($table, 'request_number', 'application_id', false);
    }

    public function down(): void
    {
        $this->renameColumn('inspections', 'application_id', 'request_number', true);
        $table = Schema::connection('sibi')->hasTable('application_expedients')
            ? 'application_expedients'
            : 'request_requirements';

        $this->renameColumn($table, 'application_id', 'request_number', false);
    }

    protected function renameColumn(string $table, string $from, string $to, bool $nullOnDelete): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable($table) || ! $schema->hasColumn($table, $from)) {
            return;
        }

        $this->dropForeignKeysOnColumn($table, $from);

        DB::connection('sibi')->statement(
            "ALTER TABLE {$table} RENAME COLUMN {$from} TO {$to}"
        );

        foreach ([
            "{$table}_{$from}_index" => "{$table}_{$to}_index",
            "{$table}_{$from}_unique" => "{$table}_{$to}_unique",
        ] as $old => $new) {
            DB::connection('sibi')->statement("ALTER INDEX IF EXISTS {$old} RENAME TO {$new}");
        }

        if (! $this->foreignKeyExists($table, $to)) {
            $schema->table($table, function (Blueprint $blueprint) use ($table, $to, $nullOnDelete) {
                $foreign = $blueprint->foreign($to)->references('id')->on('application')->cascadeOnUpdate();
                if ($nullOnDelete) {
                    $foreign->nullOnDelete();
                } else {
                    $foreign->cascadeOnDelete();
                }
            });
        }
    }

    protected function dropForeignKeysOnColumn(string $table, string $column): void
    {
        $keys = DB::connection('sibi')->select('
            SELECT con.conname AS name
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_attribute att ON att.attrelid = con.conrelid AND att.attnum = ANY (con.conkey)
            WHERE con.contype = \'f\'
              AND rel.relname = ?
              AND att.attname = ?
        ', [$table, $column]);

        foreach ($keys as $key) {
            DB::connection('sibi')->statement(
                "ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$key->name}"
            );
        }
    }

    protected function foreignKeyExists(string $table, string $column): bool
    {
        $row = DB::connection('sibi')->selectOne(
            "SELECT 1
             FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage kcu
               ON tc.constraint_name = kcu.constraint_name
              AND tc.table_schema = kcu.table_schema
             WHERE tc.constraint_type = 'FOREIGN KEY'
               AND tc.table_schema = current_schema()
               AND tc.table_name = ?
               AND kcu.column_name = ?
             LIMIT 1",
            [$table, $column]
        );

        return $row !== null;
    }
};
