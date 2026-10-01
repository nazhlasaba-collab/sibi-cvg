<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('persona')) {
            Schema::create('persona', function (Blueprint $table) {
                // PK: cédula o RIF
                $table->string('ci_solicitante', 12)->primary();

                // Datos personales
                $table->string('nombre', 50)->nullable();
                $table->string('apellido', 50)->nullable();
                $table->string('estado_civil', 20)->nullable();
                $table->string('direccion', 250)->nullable();
                $table->string('otra_direccion', 250)->nullable();
                $table->string('nacionalidad', 20)->nullable();
                $table->string('profesion', 50)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('sexo', 20)->nullable();
                $table->date('fecha_nac')->nullable();
                $table->integer('id_usuario')->nullable();
                $table->char('rif_nac', 1)->nullable();
                $table->string('rif_solicitante', 9)->nullable();

                // Discriminante: 'N' Natural, 'J' Jurídica
                $table->char('tipo_persona', 1)->nullable()->default('N');

                // Índices
                $table->index('tipo_persona');
                $table->index('rif_solicitante');
                $table->index('nombre');
                $table->index('apellido');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('persona');
    }
};