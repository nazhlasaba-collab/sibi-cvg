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

        if ($schema->hasTable('requests') && ! $schema->hasTable('application')) {
            DB::connection('sibi')->statement('ALTER TABLE requests RENAME TO application');
        }

        if ($schema->hasTable('application') && $schema->hasColumn('application', 'request_number')) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME COLUMN request_number TO id');
        }

        if ($schema->hasTable('application') && $schema->hasColumn('application', 'request_type_id')) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME COLUMN request_type_id TO application_type_id');
        }

        if ($schema->hasTable('request_types') && ! $schema->hasTable('application_types')) {
            DB::connection('sibi')->statement('ALTER TABLE request_types RENAME TO application_types');
        }

        DB::connection('sibi')->statement('ALTER INDEX IF EXISTS requests_request_type_id_index RENAME TO application_application_type_id_index');

        $constraint = DB::connection('sibi')->selectOne("
            SELECT 1
            FROM pg_constraint
            WHERE conname = 'requests_request_type_id_foreign'
        ");

        if ($constraint) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME CONSTRAINT requests_request_type_id_foreign TO application_application_type_id_foreign');
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        $constraint = DB::connection('sibi')->selectOne("
            SELECT 1
            FROM pg_constraint
            WHERE conname = 'application_application_type_id_foreign'
        ");

        if ($constraint) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME CONSTRAINT application_application_type_id_foreign TO requests_request_type_id_foreign');
        }

        DB::connection('sibi')->statement('ALTER INDEX IF EXISTS application_application_type_id_index RENAME TO requests_request_type_id_index');

        if ($schema->hasTable('application_types') && ! $schema->hasTable('request_types')) {
            DB::connection('sibi')->statement('ALTER TABLE application_types RENAME TO request_types');
        }

        if ($schema->hasTable('application') && $schema->hasColumn('application', 'application_type_id')) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME COLUMN application_type_id TO request_type_id');
        }

        if ($schema->hasTable('application') && $schema->hasColumn('application', 'id') && ! $schema->hasColumn('application', 'request_number')) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME COLUMN id TO request_number');
        }

        if ($schema->hasTable('application') && ! $schema->hasTable('requests')) {
            DB::connection('sibi')->statement('ALTER TABLE application RENAME TO requests');
        }
    }
};
