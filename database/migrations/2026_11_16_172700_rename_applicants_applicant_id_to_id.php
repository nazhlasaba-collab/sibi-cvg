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

        if (! $schema->hasTable('applicants') || ! $schema->hasColumn('applicants', 'applicant_id')) {
            return;
        }

        $sequence = $db->selectOne("SELECT pg_get_serial_sequence('applicants', 'applicant_id') AS name");

        $db->statement('ALTER TABLE applicants RENAME COLUMN applicant_id TO id');

        if ($sequence && $sequence->name) {
            $db->statement("ALTER SEQUENCE {$sequence->name} RENAME TO applicants_id_seq");
            $db->statement('ALTER SEQUENCE applicants_id_seq OWNED BY applicants.id');
            $db->statement("ALTER TABLE applicants ALTER COLUMN id SET DEFAULT nextval('applicants_id_seq')");
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if (! $schema->hasTable('applicants') || ! $schema->hasColumn('applicants', 'id')) {
            return;
        }

        $sequence = $db->selectOne("SELECT pg_get_serial_sequence('applicants', 'id') AS name");

        $db->statement('ALTER TABLE applicants RENAME COLUMN id TO applicant_id');

        if ($sequence && $sequence->name) {
            $db->statement("ALTER SEQUENCE {$sequence->name} RENAME TO applicants_applicant_id_seq");
            $db->statement('ALTER SEQUENCE applicants_applicant_id_seq OWNED BY applicants.applicant_id');
            $db->statement("ALTER TABLE applicants ALTER COLUMN applicant_id SET DEFAULT nextval('applicants_applicant_id_seq')");
        }
    }
};
