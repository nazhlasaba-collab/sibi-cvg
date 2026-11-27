<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        DB::connection('sibi')->statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::connection('sibi')->statement(
            "CREATE INDEX IF NOT EXISTS applicants_full_name_trgm ON applicants USING gin ((COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) gin_trgm_ops)"
        );
    }

    public function down(): void
    {
        DB::connection('sibi')->statement('DROP INDEX IF EXISTS applicants_full_name_trgm');
    }
};
