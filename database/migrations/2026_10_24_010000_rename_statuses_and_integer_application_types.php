<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('request_statuses') && ! $schema->hasTable('application_statuses')) {
            DB::connection('sibi')->statement('ALTER TABLE request_statuses RENAME TO application_statuses');
        }

        if ($schema->hasTable('application_statuses') && $schema->hasColumn('application_statuses', 'request_number')) {
            $this->dropForeignKeysOnColumn('application_statuses', 'request_number');
            DB::connection('sibi')->statement(
                'ALTER TABLE application_statuses RENAME COLUMN request_number TO application_id'
            );

            if (! $this->foreignKeyExists('application_statuses', 'application_id')) {
                $schema->table('application_statuses', function (Blueprint $table) {
                    $table->foreign('application_id')
                        ->references('id')->on('application')
                        ->cascadeOnUpdate()
                        ->cascadeOnDelete();
                });
            }
        }

        if (! $schema->hasTable('application_types')) {
            return;
        }

        $idColumn = DB::connection('sibi')->selectOne("
            SELECT data_type
            FROM information_schema.columns
            WHERE table_schema = current_schema()
              AND table_name = 'application_types'
              AND column_name = 'id'
        ");

        if (! $idColumn || $idColumn->data_type !== 'character varying') {
            return;
        }

        $this->dropForeignKeysOnColumn('application', 'application_type_id');

        if (! $schema->hasColumn('application', 'application_type_id_tmp')) {
            $schema->table('application', function (Blueprint $table) {
                $table->unsignedSmallInteger('application_type_id_tmp')->nullable();
            });
        }

        DB::connection('sibi')->statement("
            UPDATE application
            SET application_type_id_tmp = CASE application_type_id
                WHEN 'U' THEN 1
                WHEN 'R' THEN 2
                ELSE NULL
            END
        ");

        $schema->drop('application_types');

        $schema->create('application_types', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('name', 50)->nullable();
        });

        DB::connection('sibi')->table('application_types')->insert([
            ['id' => 1, 'name' => 'Urbano'],
            ['id' => 2, 'name' => 'Rural'],
        ]);

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('application_types', 'id'), 2, true)"
        );

        $schema->table('application', function (Blueprint $table) {
            $table->dropColumn('application_type_id');
        });

        DB::connection('sibi')->statement(
            'ALTER TABLE application RENAME COLUMN application_type_id_tmp TO application_type_id'
        );

        if (! $this->foreignKeyExists('application', 'application_type_id')) {
            $schema->table('application', function (Blueprint $table) {
                $table->foreign('application_type_id')
                    ->references('id')->on('application_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Irreversible without losing integer mapping.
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
