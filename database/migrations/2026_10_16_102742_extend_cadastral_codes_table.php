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
            if (! Schema::connection('sibi')->hasColumn('cadastral_codes', 'state_code')) {
                $table->string('state_code', 2)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('cadastral_codes', 'municipality_code')) {
                $table->string('municipality_code', 2)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('cadastral_codes', 'parish_code')) {
                $table->string('parish_code', 2)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('cadastral_codes', 'sector_code')) {
                $table->string('sector_code', 4)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('cadastral_codes', function (Blueprint $table) {
            $table->dropColumn(['state_code', 'municipality_code', 'parish_code', 'sector_code']);
        });
    }
};