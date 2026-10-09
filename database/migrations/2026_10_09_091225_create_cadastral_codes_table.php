<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cadastral_codes', function (Blueprint $table) {
            $table->id(); // id_cod_catastral
            
            $table->string('amb', 3)->nullable();
            $table->string('manz', 4)->nullable();
            $table->string('par', 4)->nullable();
            $table->string('sbp', 3)->nullable();
            $table->string('niv', 3)->nullable();
            $table->string('und', 3)->nullable();
            
            // --- RELACIÓN CON INSPECCIÓN ---
            // El código catastral atrae (almacena) el id de la inspección
            $table->unsignedBigInteger('inspection_id')->nullable();
            $table->foreign('inspection_id')
                  ->references('id')
                  ->on('inspections')
                  ->onDelete('set null'); // Si se borra la inspección, el código catastral queda sin inspección asignada (pero no se borra).
            // -------------------------------

            // Relaciones espaciales (si aplican, según la imagen anterior)
            $table->unsignedBigInteger('sector_id')->nullable();
            $table->unsignedBigInteger('neighborhood_id')->nullable();
    
             $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('set null');
             $table->foreign('neighborhood_id')->references('id')->on('neighborhoods')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cadastral_codes');
    }
};