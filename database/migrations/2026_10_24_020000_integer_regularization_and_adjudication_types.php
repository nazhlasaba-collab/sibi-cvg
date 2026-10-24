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

        if (! $schema->hasTable('application')) {
            return;
        }

        $regularizationIdType = $this->columnDataType('regularization_types', 'id');
        if ($regularizationIdType === 'character varying') {
            $this->migrateCatalogOnApplication(
                catalogTable: 'regularization_types',
                applicationColumn: 'regularization_type_id',
                tmpColumn: 'regularization_type_id_tmp',
                createCatalog: function (Blueprint $table) {
                    $table->smallIncrements('id');
                    $table->string('name', 70)->nullable();
                },
                seed: [
                    ['id' => 1, 'name' => 'Comercial'],
                    ['id' => 2, 'name' => 'Residencial'],
                ],
                mapSql: "
                    UPDATE application
                    SET regularization_type_id_tmp = CASE regularization_type_id
                        WHEN 'COMERCIAL' THEN 1
                        WHEN 'RESIDENCIAL' THEN 2
                        ELSE NULL
                    END
                "
            );
        }

        $adjudicationIdType = $this->columnDataType('adjudications', 'id');
        if ($adjudicationIdType === 'character varying') {
            $this->migrateCatalogOnApplication(
                catalogTable: 'adjudications',
                applicationColumn: 'adjudication_id',
                tmpColumn: 'adjudication_id_tmp',
                createCatalog: function (Blueprint $table) {
                    $table->smallIncrements('id');
                    $table->string('name', 70)->nullable();
                },
                seed: [
                    ['id' => 1, 'name' => 'Venta Común'],
                    ['id' => 2, 'name' => 'Venta a Contado'],
                    ['id' => 3, 'name' => 'No Aplica'],
                ],
                mapSql: "
                    UPDATE application
                    SET adjudication_id_tmp = CASE adjudication_id
                        WHEN 'VENTA COMUN' THEN 1
                        WHEN 'VENTA A CONTADO' THEN 2
                        WHEN 'NO APLICA' THEN 3
                        ELSE NULL
                    END
                "
            );
        }
    }

    public function down(): void
    {
        //
    }

    protected function migrateCatalogOnApplication(
        string $catalogTable,
        string $applicationColumn,
        string $tmpColumn,
        callable $createCatalog,
        array $seed,
        string $mapSql
    ): void {
        $schema = Schema::connection('sibi');

        $this->dropForeignKeysOnColumn('application', $applicationColumn);

        if (! $schema->hasColumn('application', $tmpColumn)) {
            $schema->table('application', function (Blueprint $table) use ($tmpColumn) {
                $table->unsignedSmallInteger($tmpColumn)->nullable();
            });
        }

        DB::connection('sibi')->statement($mapSql);

        $schema->drop($catalogTable);

        $schema->create($catalogTable, $createCatalog);

        DB::connection('sibi')->table($catalogTable)->insert($seed);

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('{$catalogTable}', 'id'), " . count($seed) . ', true)'
        );

        $schema->table('application', function (Blueprint $table) use ($applicationColumn) {
            $table->dropColumn($applicationColumn);
        });

        DB::connection('sibi')->statement(
            "ALTER TABLE application RENAME COLUMN {$tmpColumn} TO {$applicationColumn}"
        );

        if (! $this->foreignKeyExists('application', $applicationColumn)) {
            $schema->table('application', function (Blueprint $table) use ($applicationColumn, $catalogTable) {
                $table->foreign($applicationColumn)
                    ->references('id')->on($catalogTable)
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    protected function columnDataType(string $table, string $column): ?string
    {
        if (! Schema::connection('sibi')->hasTable($table)) {
            return null;
        }

        $row = DB::connection('sibi')->selectOne("
            SELECT data_type
            FROM information_schema.columns
            WHERE table_schema = current_schema()
              AND table_name = ?
              AND column_name = ?
        ", [$table, $column]);

        return $row->data_type ?? null;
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
