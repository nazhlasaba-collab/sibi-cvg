<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('adjudicador')) {
            Schema::create('adjudicador', function (Blueprint $table) {
                $table->increments('id_adjudicador');

                $table->string('num_solicitud', 20);
                $table->string('ci_persona', 12);
                $table->boolean('es_principal')->default(false);
                $table->boolean('activo')->default(true);

                // ========== FOREIGN KEYS ==========

                $table->foreign('num_solicitud')
                      ->references('num_solicitud')->on('solicitud')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                $table->foreign('ci_persona')
                      ->references('ci_solicitante')->on('persona')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // Índices
                $table->index('num_solicitud');
                $table->index('ci_persona');
            });

            // Un adjudicador no se repite en la misma solicitud
            DB::statement("
                CREATE UNIQUE INDEX adjudicador_unico
                ON adjudicador (num_solicitud, ci_persona)
            ");

            // Solo UN adjudicador principal por solicitud
            DB::statement("
                CREATE UNIQUE INDEX adjudicador_principal_unico
                ON adjudicador (num_solicitud)
                WHERE es_principal = true
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('adjudicador');
    }
};