<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('land_data', function (Blueprint $table) {
            // Llave primaria y foránea hacia inspecciones
            // (Relación 1 a 1: cada inspección tiene un único registro de datos del terreno)
            $table->unsignedBigInteger('inspection_id')->primary();
            
            $table->foreign('inspection_id')
                  ->references('id')
                  ->on('inspections')
                  ->onDelete('cascade'); // Si se borra la inspección, se borran estos datos.

            // --- SERVICIOS BÁSICOS (Basic Services) ---
            // 'serv1_vialidad' -> road_service
            $table->string('road_service', 2)->nullable();
            
            // 'serv1_electricidad' -> electricity_service
            $table->string('electricity_service', 2)->nullable();
            
            // 'serv1_acueducto' -> water_service
            $table->string('water_service', 2)->nullable();
            
            // 'serv1_transporte' -> transport_service
            $table->string('transport_service', 2)->nullable();
            
            // 'serv1_telefono' -> phone_service
            $table->string('phone_service', 2)->nullable();
            
            // --- CARACTERÍSTICAS DEL TERRENO (Land Features) ---
            // 'topografia' -> topography
            $table->string('topography', 2)->nullable();
            
            // 'uso_actual' -> current_use
            $table->string('current_use', 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('land_data');
    }
};