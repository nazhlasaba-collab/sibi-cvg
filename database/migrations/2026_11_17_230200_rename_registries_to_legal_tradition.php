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

        if ($schema->hasTable('registries') && ! $schema->hasTable('legal_tradition')) {
            $db->statement('ALTER TABLE registries RENAME TO legal_tradition');
        }

        if ($schema->hasTable('registry_sectors') && ! $schema->hasTable('legal_tradition_sectors')) {
            $db->statement('ALTER TABLE registry_sectors RENAME TO legal_tradition_sectors');
        }

        if ($schema->hasTable('legal_tradition_sectors') && $schema->hasColumn('legal_tradition_sectors', 'registry_id')) {
            $db->statement('ALTER TABLE legal_tradition_sectors DROP CONSTRAINT IF EXISTS registry_sectors_registry_id_foreign');
            $db->statement('ALTER TABLE legal_tradition_sectors RENAME COLUMN registry_id TO legal_tradition_id');
            $db->statement(
                'ALTER TABLE legal_tradition_sectors
                 ADD CONSTRAINT legal_tradition_sectors_legal_tradition_id_foreign
                 FOREIGN KEY (legal_tradition_id) REFERENCES legal_tradition (id)'
            );
        }

        $db->statement('ALTER SEQUENCE IF EXISTS registries_id_seq RENAME TO legal_tradition_id_seq');
        $db->statement('ALTER INDEX IF EXISTS registries_pkey RENAME TO legal_tradition_pkey');
        $db->statement('ALTER INDEX IF EXISTS registry_sectors_pkey RENAME TO legal_tradition_sectors_pkey');
    }

    public function down(): void
    {
    }
};
