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

        if (! $schema->hasTable('sector_uds')) {
            return;
        }

        $renames = [
            'id_sector_ud' => 'id',
            'cod_sector_uds' => 'code',
            'nombre_sector_uds' => 'name',
            'idparroquia' => 'parish_id',
        ];

        foreach ($renames as $from => $to) {
            if ($schema->hasColumn('sector_uds', $from) && ! $schema->hasColumn('sector_uds', $to)) {
                $schema->table('sector_uds', function (Blueprint $table) use ($from, $to) {
                    $table->renameColumn($from, $to);
                });
            }
        }

        $this->renameConstraint('sector_uds_parroquia_code_unique', 'sector_uds_parish_code_unique');
        $this->renameConstraint('sector_uds_idparroquia_foreign', 'sector_uds_parish_id_foreign');
        $this->renameIndex('sector_uds_idparroquia_index', 'sector_uds_parish_id_index');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('sector_uds')) {
            return;
        }

        $this->renameConstraint('sector_uds_parish_code_unique', 'sector_uds_parroquia_code_unique');
        $this->renameConstraint('sector_uds_parish_id_foreign', 'sector_uds_idparroquia_foreign');
        $this->renameIndex('sector_uds_parish_id_index', 'sector_uds_idparroquia_index');

        $renames = [
            'id' => 'id_sector_ud',
            'code' => 'cod_sector_uds',
            'name' => 'nombre_sector_uds',
            'parish_id' => 'idparroquia',
        ];

        foreach ($renames as $from => $to) {
            if ($schema->hasColumn('sector_uds', $from) && ! $schema->hasColumn('sector_uds', $to)) {
                $schema->table('sector_uds', function (Blueprint $table) use ($from, $to) {
                    $table->renameColumn($from, $to);
                });
            }
        }
    }

    protected function renameConstraint(string $from, string $to): void
    {
        $exists = DB::connection('sibi')->selectOne(
            'SELECT 1 FROM pg_constraint WHERE conname = ? LIMIT 1',
            [$from]
        );

        if ($exists) {
            DB::connection('sibi')->statement("ALTER TABLE sector_uds RENAME CONSTRAINT {$from} TO {$to}");
        }
    }

    protected function renameIndex(string $from, string $to): void
    {
        $exists = DB::connection('sibi')->selectOne(
            'SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND indexname = ? LIMIT 1',
            [$from]
        );

        if ($exists) {
            DB::connection('sibi')->statement("ALTER INDEX {$from} RENAME TO {$to}");
        }
    }
};
