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

        if (! $schema->hasTable('applicants') || ! $schema->hasColumn('applicants', 'applicant_id')) {
            return;
        }

        $this->dropForeignKey('legal_entities', 'applicant_id');
        $this->dropForeignKey('adjudicators', 'applicant_id');
        $this->dropForeignKey('occupants', 'applicant_id');

        $this->toBigint('applicants', 'applicant_id');
        $this->toBigint('legal_entities', 'applicant_id');
        $this->toBigint('adjudicators', 'applicant_id');
        $this->toBigint('occupants', 'applicant_id');

        $db->statement('CREATE SEQUENCE IF NOT EXISTS applicants_applicant_id_seq');
        $db->statement("ALTER SEQUENCE applicants_applicant_id_seq OWNED BY applicants.applicant_id");
        $db->statement("ALTER TABLE applicants ALTER COLUMN applicant_id SET DEFAULT nextval('applicants_applicant_id_seq')");
        $db->statement("SELECT setval('applicants_applicant_id_seq', COALESCE((SELECT MAX(applicant_id) FROM applicants), 1), (SELECT COUNT(*) > 0 FROM applicants))");

        $this->addForeignKey('legal_entities');
        $this->addForeignKey('adjudicators');
        $this->addForeignKey('occupants');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        $this->dropForeignKey('legal_entities', 'applicant_id');
        $this->dropForeignKey('adjudicators', 'applicant_id');
        $this->dropForeignKey('occupants', 'applicant_id');

        foreach (['occupants', 'adjudicators', 'legal_entities', 'applicants'] as $table) {
            if ($schema->hasTable($table) && $schema->hasColumn($table, 'applicant_id')) {
                $db->statement("ALTER TABLE {$table} ALTER COLUMN applicant_id TYPE varchar(12) USING applicant_id::varchar");
            }
        }

        $this->addForeignKey('legal_entities');
        $this->addForeignKey('adjudicators');
        $this->addForeignKey('occupants');
    }

    protected function toBigint(string $table, string $column): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable($table) || ! $schema->hasColumn($table, $column)) {
            return;
        }

        $type = DB::connection('sibi')->selectOne(
            'SELECT data_type FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?',
            [$table, $column]
        );

        if (! $type || in_array($type->data_type, ['bigint', 'integer', 'smallint'], true)) {
            return;
        }

        DB::connection('sibi')->statement(
            "ALTER TABLE {$table} ALTER COLUMN {$column} TYPE bigint USING NULLIF({$column}::text, '')::bigint"
        );
    }

    protected function dropForeignKey(string $table, string $column): void
    {
        if (! Schema::connection('sibi')->hasTable($table)) {
            return;
        }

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
            DB::connection('sibi')->statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS \"{$key->name}\"");
        }
    }

    protected function addForeignKey(string $table): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable($table) || ! $schema->hasColumn($table, 'applicant_id')) {
            return;
        }

        if (! $schema->hasTable('applicants') || ! $schema->hasColumn('applicants', 'applicant_id')) {
            return;
        }

        $exists = DB::connection('sibi')->selectOne('
            SELECT 1
            FROM pg_constraint con
            JOIN pg_class rel ON rel.oid = con.conrelid
            JOIN pg_attribute att ON att.attrelid = con.conrelid AND att.attnum = ANY (con.conkey)
            WHERE con.contype = \'f\'
              AND rel.relname = ?
              AND att.attname = \'applicant_id\'
            LIMIT 1
        ', [$table]);

        if ($exists) {
            return;
        }

        $schema->table($table, function (Blueprint $blueprint) {
            $blueprint->foreign('applicant_id')
                ->references('applicant_id')
                ->on('applicants')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }
};
