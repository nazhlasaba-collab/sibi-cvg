<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('sibi')->hasTable('request_types')) {
            Schema::connection('sibi')->create('request_types', function (Blueprint $table) {
                // PK string: 'U' = Urbano, 'R' = Rural (viene de solicitud.tipo_solicitud)
                $table->string('id', 1)->primary();
                $table->string('name', 50)->nullable();
            });
        }

        DB::connection('sibi')->table('request_types')->upsert(
            [
                ['id' => 'U', 'name' => 'Urbano'],
                ['id' => 'R', 'name' => 'Rural'],
            ],
            ['id'],
            ['name']
        );
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('request_types');
    }
};