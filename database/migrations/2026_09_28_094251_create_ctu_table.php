<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ctu', function (Blueprint $table) {
            $table->id('id_ctu');

            $table->string('cod_asocia', 10)->nullable();
            $table->string('nombre', 50)->nullable();
            $table->string('nom_represen', 40)->nullable();
            $table->string('ced_represen', 11)->nullable();
            $table->string('cargo', 20)->nullable();
            $table->string('telefono', 50)->nullable();

            // Campos financieros
            $table->float('areacompro')->nullable();
            $table->float('montoreser')->nullable();
            $table->float('inicial')->nullable();
            $table->float('descuento')->nullable();

            $table->smallInteger('nro_cuotas')->nullable();
            $table->string('nro_inscri', 10)->nullable();
            $table->string('protocolo', 60)->nullable();
            $table->string('oficina', 50)->nullable();
            $table->string('anio', 4)->nullable();
            $table->date('fechap')->nullable();
            $table->smallInteger('nrop')->default(0);
            $table->string('trimestre', 40)->nullable();

            $table->timestamps();

            // Índices útiles
            $table->index('cod_asocia');
            $table->index('ced_represen');
            $table->index('nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctu');
    }
};