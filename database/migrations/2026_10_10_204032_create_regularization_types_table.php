<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('sibi')->hasTable('regularization_types')) {
            Schema::connection('sibi')->create('regularization_types', function (Blueprint $table) {
                // PK string: tipo de regularización (viene de solicitud.tipo_regul)
                $table->string('id', 25)->primary();
                $table->string('name', 70)->nullable();
            });
        }

        DB::connection('sibi')->table('regularization_types')->upsert(
            [
                ['id' => 'COMERCIAL',   'name' => 'Comercial'],
                ['id' => 'RESIDENCIAL', 'name' => 'Residencial'],
            ],
            ['id'],
            ['name']
        );
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('regularization_types');
    }
};