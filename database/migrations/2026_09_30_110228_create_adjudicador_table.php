<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('adjudicador')) {
            Schema::create('adjudicador', function (Blueprint $table) {
                $table->increments('id_adjudicador');

                // FK a persona
                $table->string('ci_solicitante', 12);

                // FK a solicitud (VARCHAR, coincide con solicitud.num_solicitud)
                $table->string('num_solicitud', 20);

                // FK → persona
                $table->foreign('ci_solicitante')
                      ->references('ci_solicitante')->on('persona')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // FK → solicitud
                $table->foreign('num_solicitud')
                      ->references('num_solicitud')->on('solicitud')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // UNIQUE 1:1
                $table->unique('num_solicitud');

                $table->index('ci_solicitante');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('adjudicador');
    }
};