<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->dropUnique('cadastral_codes_par_unique');
            $table->unique(
                ['amb', 'manz', 'par', 'sbp', 'niv', 'und', 'sector_id'],
                'cadastral_codes_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->dropUnique('cadastral_codes_code_unique');
            $table->unique('par', 'cadastral_codes_par_unique');
        });
    }
};
