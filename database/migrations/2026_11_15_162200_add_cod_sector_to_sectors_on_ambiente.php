<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        Schema::connection('ambiente')->table('sectors', function (Blueprint $table) {
            if (! Schema::connection('ambiente')->hasColumn('sectors', 'cod_sector')) {
                $table->string('cod_sector', 3)->nullable()->after('name')->comment('Código catastral del sector. No es el id.');
            }
        });

        DB::connection('ambiente')->table('sectors')
            ->whereNull('cod_sector')
            ->whereNotNull('code')
            ->whereRaw('char_length(code) <= 3')
            ->update(['cod_sector' => DB::raw('code')]);
    }

    public function down(): void
    {
        Schema::connection('ambiente')->table('sectors', function (Blueprint $table) {
            if (Schema::connection('ambiente')->hasColumn('sectors', 'cod_sector')) {
                $table->dropColumn('cod_sector');
            }
        });
    }
};
