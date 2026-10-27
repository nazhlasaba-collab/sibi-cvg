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
        $db = DB::connection('sibi');

        if ($schema->hasTable('people') && ! $schema->hasTable('applicants')) {
            $db->statement('ALTER TABLE people RENAME TO applicants');
        }

        if (! $schema->hasTable('applicants')) {
            return;
        }

        if ($schema->hasColumn('applicants', 'person_id') && ! $schema->hasColumn('applicants', 'applicant_id')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN person_id TO applicant_id');
        }

        if ($schema->hasColumn('applicants', 'person_type') && ! $schema->hasColumn('applicants', 'applicant_type')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN person_type TO applicant_type');
        }

        $db->statement('ALTER INDEX IF EXISTS people_pkey RENAME TO applicants_pkey');
        $db->statement('ALTER INDEX IF EXISTS people_person_type_index RENAME TO applicants_applicant_type_index');
        $db->statement('ALTER INDEX IF EXISTS people_application_id_unique RENAME TO applicants_application_id_unique');
        $db->statement('ALTER INDEX IF EXISTS people_application_id_index RENAME TO applicants_application_id_index');
        $db->statement('ALTER INDEX IF EXISTS people_tax_id_index RENAME TO applicants_tax_id_index');
        $db->statement('ALTER INDEX IF EXISTS people_first_name_index RENAME TO applicants_first_name_index');
        $db->statement('ALTER INDEX IF EXISTS people_last_name_index RENAME TO applicants_last_name_index');

        foreach (['legal_entities', 'adjudicators', 'occupants'] as $table) {
            $this->renamePersonIdColumn($table, 'applicants', 'applicant_id');
        }

        if ($schema->hasTable('requirements') && $schema->hasColumn('requirements', 'person_type') && ! $schema->hasColumn('requirements', 'applicant_type')) {
            $db->statement('ALTER TABLE requirements RENAME COLUMN person_type TO applicant_type');
        }

        $this->ensureApplicantsApplicationForeignKey($schema);
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if ($schema->hasTable('requirements') && $schema->hasColumn('requirements', 'applicant_type') && ! $schema->hasColumn('requirements', 'person_type')) {
            $db->statement('ALTER TABLE requirements RENAME COLUMN applicant_type TO person_type');
        }

        foreach (['occupants', 'adjudicators', 'legal_entities'] as $table) {
            $this->renamePersonIdColumn($table, 'people', 'person_id', true);
        }

        if ($schema->hasTable('applicants')) {
            if ($schema->hasColumn('applicants', 'applicant_type') && ! $schema->hasColumn('applicants', 'person_type')) {
                $db->statement('ALTER TABLE applicants RENAME COLUMN applicant_type TO person_type');
            }

            if ($schema->hasColumn('applicants', 'applicant_id') && ! $schema->hasColumn('applicants', 'person_id')) {
                $db->statement('ALTER TABLE applicants RENAME COLUMN applicant_id TO person_id');
            }

            if (! $schema->hasTable('people')) {
                $db->statement('ALTER TABLE applicants RENAME TO people');
            }
        }
    }

    protected function renamePersonIdColumn(string $table, string $referencedTable, string $referencedColumn, bool $reverse = false): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if (! $schema->hasTable($table)) {
            return;
        }

        $from = $reverse ? 'applicant_id' : 'person_id';
        $to = $reverse ? 'person_id' : 'applicant_id';

        if (! $schema->hasColumn($table, $from) || $schema->hasColumn($table, $to)) {
            if ($schema->hasColumn($table, $to) && ! $this->foreignKeyExists($table, $to)) {
                $this->addApplicantForeignKey($table, $to, $referencedTable, $referencedColumn);
            }

            return;
        }

        $this->dropForeignKeysOnColumn($table, $from);

        $db->statement("ALTER TABLE {$table} RENAME COLUMN {$from} TO {$to}");

        $db->statement("ALTER INDEX IF EXISTS {$table}_{$from}_index RENAME TO {$table}_{$to}_index");

        if ($table === 'adjudicators') {
            $db->statement('ALTER INDEX IF EXISTS adjudicators_unique RENAME TO adjudicators_application_applicant_unique');
            $db->statement('ALTER INDEX IF EXISTS adjudicators_application_person_unique RENAME TO adjudicators_application_applicant_unique');
        }

        $this->addApplicantForeignKey($table, $to, $referencedTable, $referencedColumn);
    }

    protected function addApplicantForeignKey(string $table, string $column, string $referencedTable, string $referencedColumn): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable($referencedTable) || ! $schema->hasColumn($referencedTable, $referencedColumn)) {
            return;
        }

        if ($this->foreignKeyExists($table, $column)) {
            return;
        }

        $onDelete = $table === 'occupants' ? 'cascade' : 'cascade';

        $schema->table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $referencedColumn, $onDelete) {
            $foreign = $blueprint->foreign($column)
                ->references($referencedColumn)
                ->on($referencedTable)
                ->cascadeOnUpdate();

            if ($onDelete === 'cascade') {
                $foreign->cascadeOnDelete();
            }
        });
    }

    protected function ensureApplicantsApplicationForeignKey($schema): void
    {
        if (! $schema->hasTable('application') || ! $schema->hasColumn('applicants', 'application_id')) {
            return;
        }

        if ($this->foreignKeyExists('applicants', 'application_id')) {
            return;
        }

        $schema->table('applicants', function (Blueprint $table) {
            $table->foreign('application_id')
                ->references('id')->on('application')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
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
