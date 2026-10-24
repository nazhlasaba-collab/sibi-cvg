<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->copySectorUdsToAmbiente();
        $this->dropForeignKeysToGeoTables();

        $schema = Schema::connection('sibi');

        foreach (['sector_uds', 'sectors', 'parishes', 'municipalities', 'states'] as $table) {
            $schema->dropIfExists($table);
        }
    }

    public function down(): void
    {
        // Las tablas geográficas quedan en db_ambiente.
    }

    protected function copySectorUdsToAmbiente(): void
    {
        $sibi = Schema::connection('sibi');
        $ambiente = Schema::connection('ambiente');

        if (! $sibi->hasTable('sector_uds') || ! $ambiente->hasTable('sector_uds')) {
            return;
        }

        $parishIds = DB::connection('ambiente')->table('parishes')->pluck('id')->all();
        $parishIds = array_fill_keys($parishIds, true);

        $rows = DB::connection('sibi')->table('sector_uds')->orderBy('id')->get();

        foreach ($rows as $row) {
            $parishId = $row->parish_id;
            if ($parishId !== null && ! isset($parishIds[$parishId])) {
                $parishId = null;
            }

            DB::connection('ambiente')->table('sector_uds')->updateOrInsert(
                ['id' => $row->id],
                [
                    'code' => $row->code,
                    'name' => $row->name,
                    'parish_id' => $parishId,
                ]
            );
        }
    }

    protected function dropForeignKeysToGeoTables(): void
    {
        $foreignKeys = DB::connection('sibi')->select("
            SELECT tc.table_name, tc.constraint_name
            FROM information_schema.table_constraints AS tc
            JOIN information_schema.referential_constraints AS rc
                ON tc.constraint_name = rc.constraint_name
               AND tc.constraint_schema = rc.constraint_schema
            JOIN information_schema.constraint_column_usage AS ccu
                ON rc.unique_constraint_name = ccu.constraint_name
               AND rc.unique_constraint_schema = ccu.constraint_schema
            WHERE tc.constraint_type = 'FOREIGN KEY'
              AND tc.table_schema = 'public'
              AND ccu.table_name IN ('states', 'municipalities', 'parishes', 'sector_uds', 'sectors')
        ");

        foreach ($foreignKeys as $foreignKey) {
            DB::connection('sibi')->statement(sprintf(
                'ALTER TABLE %s DROP CONSTRAINT %s',
                $foreignKey->table_name,
                $foreignKey->constraint_name
            ));
        }
    }
};
