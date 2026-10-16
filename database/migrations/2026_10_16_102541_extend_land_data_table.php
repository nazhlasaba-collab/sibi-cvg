<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        // Si la tabla no existe, la crea completa
        if (! Schema::connection('sibi')->hasTable('land_data')) {
            Schema::connection('sibi')->create('land_data', function (Blueprint $table) {
                $table->smallInteger('inspection_id')->primary();

                // Servicios (V = Sí, F = No)
                $table->string('road_service', 2)->nullable();          // serv1_vialidad
                $table->string('electricity_service', 2)->nullable();   // serv1_electricidad
                $table->string('water_service', 2)->nullable();         // serv1_acueducto
                $table->string('transport_service', 2)->nullable();     // serv1_transporte
                $table->string('phone_service', 2)->nullable();         // serv1_telefono

                // Terreno
                $table->string('topography', 2)->nullable();            // topografia (R = Regular, I = Irregular, A = Accidentada)
                $table->string('current_use', 2)->nullable();           // uso_actual (R = Residencial, C = Comercial, etc.)
                $table->string('zoning', 15)->nullable();               // zonificacion (ej: R-3, HHFC)
                $table->double('land_area')->nullable();                // area (m²)
                $table->double('unit_price')->nullable();               // precio_unitario (Bs/m²)

                // FK
                $table->foreign('inspection_id')
                    ->references('id')->on('inspections')
                    ->onUpdate('cascade')->onDelete('cascade');
            });

            return;
        }

        // Si ya existe, solo agrega las columnas que falten
        Schema::connection('sibi')->table('land_data', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('land_data', 'zoning')) {
                $table->string('zoning', 15)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('land_data', 'land_area')) {
                $table->double('land_area')->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('land_data', 'unit_price')) {
                $table->double('unit_price')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Si quieres hacer rollback completo, borra la tabla entera
        // Schema::connection('sibi')->dropIfExists('land_data');

        // O solo las columnas nuevas
        Schema::connection('sibi')->table('land_data', function (Blueprint $table) {
            if (Schema::connection('sibi')->hasColumn('land_data', 'zoning')) {
                $table->dropColumn('zoning');
            }
            if (Schema::connection('sibi')->hasColumn('land_data', 'land_area')) {
                $table->dropColumn('land_area');
            }
            if (Schema::connection('sibi')->hasColumn('land_data', 'unit_price')) {
                $table->dropColumn('unit_price');
            }
        });
    }
};