<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        Schema::connection('ambiente')->table('states', function (Blueprint $table) {
            if (! Schema::connection('ambiente')->hasColumn('states', 'cod_state')) {
                $table->string('cod_state', 20)->nullable()->after('name')->comment('Código del estado.');
            }
        });

        Schema::connection('ambiente')->table('municipalities', function (Blueprint $table) {
            if (! Schema::connection('ambiente')->hasColumn('municipalities', 'cod_municipality')) {
                $table->string('cod_municipality', 20)->nullable()->after('name')->comment('Código del municipio.');
            }
        });

        Schema::connection('ambiente')->table('parishes', function (Blueprint $table) {
            if (! Schema::connection('ambiente')->hasColumn('parishes', 'cod_parish')) {
                $table->string('cod_parish', 20)->nullable()->after('name')->comment('Código de la parroquia.');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('ambiente')->table('states', function (Blueprint $table) {
            if (Schema::connection('ambiente')->hasColumn('states', 'cod_state')) {
                $table->dropColumn('cod_state');
            }
        });

        Schema::connection('ambiente')->table('municipalities', function (Blueprint $table) {
            if (Schema::connection('ambiente')->hasColumn('municipalities', 'cod_municipality')) {
                $table->dropColumn('cod_municipality');
            }
        });

        Schema::connection('ambiente')->table('parishes', function (Blueprint $table) {
            if (Schema::connection('ambiente')->hasColumn('parishes', 'cod_parish')) {
                $table->dropColumn('cod_parish');
            }
        });
    }
};
