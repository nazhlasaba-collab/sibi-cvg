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
        DB::connection('sibi')->statement('
            ALTER TABLE cadastral_codes
            DROP CONSTRAINT IF EXISTS cadastral_codes_code_unique
        ');

        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->unique('par', 'cadastral_codes_par_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->dropUnique('cadastral_codes_par_unique');
        });

        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->unique(
                ['amb', 'manz', 'par', 'sbp', 'niv', 'und'],
                'cadastral_codes_code_unique'
            );
        });
    }
};
