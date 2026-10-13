<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('sibi')->hasTable('adjudications')) {
            Schema::connection('sibi')->create('adjudications', function (Blueprint $table) {
                // PK string: forma de adjudicación (viene de solicitud.forma_adjudica)
                $table->string('id', 25)->primary();
                $table->string('name', 70)->nullable();
            });
        }

        DB::connection('sibi')->table('adjudications')->upsert(
            [
                ['id' => 'VENTA COMUN',    'name' => 'Venta Común'],
                ['id' => 'VENTA A CONTADO','name' => 'Venta a Contado'],
                ['id' => 'NO APLICA',      'name' => 'No Aplica'],
            ],
            ['id'],
            ['name']
        );
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('adjudications');
    }
};