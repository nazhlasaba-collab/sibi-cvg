<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('land_data', function (Blueprint $table) {
            $table->unsignedBigInteger('inspection_id')->primary();

            $table->string('road_service', 2)->nullable();
            $table->string('electricity_service', 2)->nullable();
            $table->string('water_service', 2)->nullable();
            $table->string('transport_service', 2)->nullable();
            $table->string('phone_service', 2)->nullable();
            $table->string('topography', 2)->nullable();
            $table->string('current_use', 2)->nullable();

            $table->foreign('inspection_id')
                ->references('id')->on('inspections')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('land_data');
    }
};