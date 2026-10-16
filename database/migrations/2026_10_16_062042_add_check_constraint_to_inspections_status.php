<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        // ✅ Sin prefijo de "sibi." — la conexión ya está en la BD sibi
        DB::connection('sibi')->statement("
            UPDATE inspections
            SET status = '0'
            WHERE status IS NULL OR status NOT IN ('0','1')
        ");

        DB::connection('sibi')->statement("
            ALTER TABLE inspections
            ALTER COLUMN status TYPE varchar(1)
        ");

        DB::connection('sibi')->statement("
            ALTER TABLE inspections
            DROP CONSTRAINT IF EXISTS inspections_status_check
        ");

        DB::connection('sibi')->statement("
            ALTER TABLE inspections
            ADD CONSTRAINT inspections_status_check
            CHECK (status IN ('0','1'))
        ");

        DB::connection('sibi')->statement("
            ALTER TABLE inspections
            ALTER COLUMN status SET DEFAULT '0'
        ");
    }

    public function down(): void
    {
        DB::connection('sibi')->statement("
            ALTER TABLE inspections
            DROP CONSTRAINT IF EXISTS inspections_status_check
        ");
    }
};
