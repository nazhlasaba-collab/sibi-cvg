<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('persona_juridica')) {
            Schema::create('persona_juridica', function (Blueprint $table) {
                $table->increments('id_persona_juridica');

                // FK a persona
                $table->string('ci_solicitante', 12)->nullable();

                // Datos de la empresa
                $table->string('razon_social', 150)->nullable();
                $table->string('rif', 15)->nullable();
                $table->char('tipo_rif', 1)->nullable();
                $table->string('numero_rif', 9)->nullable();

                // Representante legal
                $table->string('representante_legal', 100)->nullable();
                $table->string('ced_representante', 12)->nullable();
                $table->string('cargo_representante', 50)->nullable();

                // Contacto
                $table->string('telefono_empresa', 30)->nullable();
                $table->string('correo_empresa', 100)->nullable();
                $table->string('direccion_fiscal', 250)->nullable();

                // Registro mercantil
                $table->date('fecha_constitucion')->nullable();
                $table->string('registro_mercantil', 50)->nullable();
                $table->string('tomo', 20)->nullable();

                // Auditoría
                $table->integer('id_usuario')->nullable();
                $table->boolean('activo')->default(true);

                // FK
                $table->foreign('ci_solicitante')
                      ->references('ci_solicitante')->on('persona')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // Índices
                $table->index('rif');
                $table->index('razon_social');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('persona_juridica');
    }
};