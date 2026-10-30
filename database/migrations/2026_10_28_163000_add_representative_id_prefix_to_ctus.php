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

        if ($schema->hasTable('ctus') && ! $schema->hasColumn('ctus', 'representative_id_prefix')) {
            $schema->table('ctus', function (Blueprint $table) {
                $table->char('representative_id_prefix', 1)->nullable()->after('representative_name');
            });
        }

        if ($schema->hasTable('ctus') && $schema->hasColumn('ctus', 'representative_id_prefix')) {
            $db->statement("
                UPDATE ctus
                SET representative_id_prefix = UPPER(SPLIT_PART(representative_id, '-', 1)),
                    representative_id = SPLIT_PART(representative_id, '-', 2)
                WHERE representative_id LIKE '%-%'
                  AND representative_id_prefix IS NULL
            ");
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if ($schema->hasTable('ctus') && $schema->hasColumn('ctus', 'representative_id_prefix')) {
            $db->statement("
                UPDATE ctus
                SET representative_id = representative_id_prefix || '-' || representative_id
                WHERE representative_id_prefix IS NOT NULL
                  AND representative_id NOT LIKE '%-%'
            ");

            $schema->table('ctus', function (Blueprint $table) {
                $table->dropColumn('representative_id_prefix');
            });
        }
    }
};
