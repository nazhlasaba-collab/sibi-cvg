<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if (! $schema->hasTable('legal_entities')) {
            return;
        }

        if ($schema->hasColumn('legal_entities', 'tax_id_prefix') && ! $schema->hasColumn('legal_entities', 'cedula_prefix')) {
            $db->statement('ALTER TABLE legal_entities RENAME COLUMN tax_id_prefix TO cedula_prefix');
        }

        if ($schema->hasColumn('legal_entities', 'tax_id_number') && ! $schema->hasColumn('legal_entities', 'cedula')) {
            $db->statement('ALTER TABLE legal_entities RENAME COLUMN tax_id_number TO cedula');
        } elseif ($schema->hasColumn('legal_entities', 'tax_id') && ! $schema->hasColumn('legal_entities', 'cedula')) {
            $db->statement('ALTER TABLE legal_entities RENAME COLUMN tax_id TO cedula');
        }

        if ($schema->hasColumn('legal_entities', 'tax_id') && $schema->hasColumn('legal_entities', 'cedula')) {
            $db->statement('
                UPDATE legal_entities
                SET cedula = tax_id
                WHERE (cedula IS NULL OR cedula = \'\') AND tax_id IS NOT NULL
            ');
            $schema->table('legal_entities', function ($table) {
                $table->dropColumn('tax_id');
            });
        }

        $db->statement('ALTER INDEX IF EXISTS legal_entities_tax_id_index RENAME TO legal_entities_cedula_index');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if (! $schema->hasTable('legal_entities')) {
            return;
        }

        $db->statement('ALTER INDEX IF EXISTS legal_entities_cedula_index RENAME TO legal_entities_tax_id_index');

        if ($schema->hasColumn('legal_entities', 'cedula_prefix') && ! $schema->hasColumn('legal_entities', 'tax_id_prefix')) {
            $db->statement('ALTER TABLE legal_entities RENAME COLUMN cedula_prefix TO tax_id_prefix');
        }

        if ($schema->hasColumn('legal_entities', 'cedula') && ! $schema->hasColumn('legal_entities', 'tax_id_number')) {
            $db->statement('ALTER TABLE legal_entities RENAME COLUMN cedula TO tax_id_number');
        }
    }
};
