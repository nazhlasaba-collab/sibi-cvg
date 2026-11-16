<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        foreach (['states', 'municipalities', 'parishes', 'sectors'] as $table) {
            $max = DB::connection('ambiente')->table($table)->max('id');
            if ($max) {
                DB::connection('ambiente')->statement("SELECT setval('{$table}_id_seq', {$max})");
            }
        }
    }

    public function down(): void
    {
    }
};
