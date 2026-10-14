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

        if ($schema->hasTable('cadastral_codes') && $schema->hasTable('sector_uds')) {
            $this->dropForeignKeysTo('sectors');

            DB::connection('sibi')->statement('
                UPDATE cadastral_codes
                SET sector_id = NULL
                WHERE sector_id IS NOT NULL
                  AND NOT EXISTS (
                      SELECT 1 FROM sector_uds WHERE sector_uds.id = cadastral_codes.sector_id
                  )
            ');

            $column = DB::connection('sibi')->selectOne("
                SELECT data_type
                FROM information_schema.columns
                WHERE table_schema = current_schema()
                  AND table_name = 'cadastral_codes'
                  AND column_name = 'sector_id'
            ");

            if ($column && $column->data_type !== 'integer') {
                DB::connection('sibi')->statement('
                    ALTER TABLE cadastral_codes
                    ALTER COLUMN sector_id TYPE integer
                    USING sector_id::integer
                ');
            }

            if (! $this->foreignKeyExists('cadastral_codes', 'sector_id')) {
                $schema->table('cadastral_codes', function (Blueprint $table) {
                    $table->foreign('sector_id', 'cadastral_codes_sector_id_foreign')
                        ->references('id')->on('sector_uds')
                        ->nullOnDelete();
                });
            }
        }

        $schema->dropIfExists('sectors');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('sectors')) {
            $schema->create('sectors', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('code', 3)->nullable();
                $table->string('name', 50)->nullable();
                $table->unsignedBigInteger('parish_id')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function dropForeignKeysTo(string $referencedTable): void
    {
        $keys = DB::connection('sibi')->select('
            SELECT con.conname AS name, rel.relname AS table_name
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_class ref ON ref.oid = con.confrelid
            WHERE con.contype = \'f\'
              AND ref.relname = ?
        ', [$referencedTable]);

        foreach ($keys as $key) {
            DB::connection('sibi')->statement(
                "ALTER TABLE {$key->table_name} DROP CONSTRAINT {$key->name}"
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
