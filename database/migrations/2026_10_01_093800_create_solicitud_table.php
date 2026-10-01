<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('solicitud')) {
            Schema::create('solicitud', function (Blueprint $table) {
                // PK
                $table->string('num_solicitud', 20)->primary();

                // Persona principal (quien hizo la solicitud)
                // UNIQUE: una persona solo puede ser principal de UNA solicitud
                $table->string('ci_solicitante', 12)->nullable()->unique();

                // FKs a catálogos
                $table->unsignedInteger('id_ctu')->nullable();
                $table->unsignedInteger('id_regularizacion')->nullable();
                $table->unsignedInteger('id_adjudicacion')->nullable();
                $table->unsignedInteger('id_tipo_solicitud')->nullable();

                // Datos propios
                $table->text('observaciones')->nullable();
                $table->date('fecha')->nullable();
                $table->date('fecha_registro_inicio')->nullable();
                $table->date('fecha_registro_fin')->nullable();

                // ========== FOREIGN KEYS ==========

                $table->foreign('ci_solicitante')
                      ->references('ci_solicitante')->on('persona')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('id_ctu')
                      ->references('id_ctu')->on('ctu')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                // ⚠️ CORREGIDO: la PK real es id_regularizacion
                $table->foreign('id_regularizacion')
                      ->references('id_regularizacion')->on('tipo_regularizacion')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('id_adjudicacion')
                      ->references('id_adjudicacion')->on('adjudicacion')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('id_tipo_solicitud')
                      ->references('id_tipo_solicitud')->on('tipo_solicitud')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                // Índices
                $table->index('id_ctu');
                $table->index('id_regularizacion');
                $table->index('id_adjudicacion');
                $table->index('id_tipo_solicitud');
                $table->index('fecha');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud');
    }
};