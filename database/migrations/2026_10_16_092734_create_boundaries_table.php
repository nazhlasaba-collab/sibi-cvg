<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('boundaries', function (Blueprint $table) {
            $table->bigIncrements('id');

            // FK a inspections
            $table->unsignedBigInteger('inspection_id');

            // Tipo de lindero: 'F' (Franco) | 'NF' (No Franco)
            $table->string('boundary_type', 2)->nullable();

            // Descripciones por orientación
            $table->string('north', 250)->nullable();
            $table->string('south', 250)->nullable();
            $table->string('east', 250)->nullable();
            $table->string('west', 250)->nullable();

            // Croquis (ruta del archivo subido)
            $table->string('sketch_path', 255)->nullable();

            // Auditoría
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            // Índices
            $table->index('inspection_id');
            $table->index('boundary_type');

            // FK
            $table->foreign('inspection_id')
                ->references('id')
                ->on('inspections')
                ->onUpdate('cascade')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('boundaries');
    }
};