<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('people')) {
            return;
        }

        $hasRequestNumber = $schema->hasColumn('people', 'request_number');
        $hasApplicationId = $schema->hasColumn('people', 'application_id');

        if (! $hasRequestNumber && $hasApplicationId) {
            $this->ensureApplicationIdForeignKey($schema);

            return;
        }

        if (! $hasRequestNumber) {
            return;
        }

        if ($hasApplicationId) {
            $this->dropForeignKeysOnColumn('people', 'request_number');

            DB::connection('sibi')->statement('
                UPDATE people
                SET application_id = request_number
                WHERE application_id IS NULL
                  AND request_number IS NOT NULL
            ');

            $schema->table('people', function (Blueprint $table) {
                $table->dropColumn('request_number');
            });
        } else {
            $this->dropForeignKeysOnColumn('people', 'request_number');

            DB::connection('sibi')->statement(
                'ALTER TABLE people RENAME COLUMN request_number TO application_id'
            );
        }

        DB::connection('sibi')->statement(
            'ALTER INDEX IF EXISTS people_request_number_unique RENAME TO people_application_id_unique'
        );
        DB::connection('sibi')->statement(
            'ALTER INDEX IF EXISTS people_request_number_index RENAME TO people_application_id_index'
        );

        $this->ensureApplicationIdForeignKey($schema);
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('people') || ! $schema->hasColumn('people', 'application_id')) {
            return;
        }

        $this->dropForeignKeysOnColumn('people', 'application_id');

        DB::connection('sibi')->statement(
            'ALTER TABLE people RENAME COLUMN application_id TO request_number'
        );

        DB::connection('sibi')->statement(
            'ALTER INDEX IF EXISTS people_application_id_unique RENAME TO people_request_number_unique'
        );
        DB::connection('sibi')->statement(
            'ALTER INDEX IF EXISTS people_application_id_index RENAME TO people_request_number_index'
        );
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

    protected function ensureApplicationIdForeignKey($schema): void
    {
        if (! $schema->hasTable('application') || ! $schema->hasColumn('people', 'application_id')) {
            return;
        }

        if ($this->foreignKeyExists('people', 'application_id')) {
            return;
        }

        $schema->table('people', function (Blueprint $table) {
            $table->foreign('application_id')
                ->references('id')->on('application')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }
};
