<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('operational_data', function (Blueprint $table) {
            $table->unsignedBigInteger('inspection_id')->primary();

            // FKs a catálogos
            $table->unsignedBigInteger('technician_id')->nullable();
            $table->unsignedBigInteger('coordinator_id')->nullable();

            // Comité
            $table->string('committee_number', 20)->nullable();

            // Revisado por (nombre libre, no FK)
            $table->string('reviewed_by', 100)->nullable();

            // Conformación del ocupante
            $table->string('occupant_full_name', 150)->nullable();
            $table->string('occupant_id_number', 15)->nullable();

            $table->timestamps();

            $table->index('technician_id');
            $table->index('coordinator_id');

            $table->foreign('inspection_id')
                ->references('id')->on('inspections')
                ->onUpdate('cascade')->onDelete('cascade');

            $table->foreign('technician_id')
                ->references('id')->on('technicians')
                ->onUpdate('cascade')->onDelete('set null');

            $table->foreign('coordinator_id')
                ->references('id')->on('coordinators')
                ->onUpdate('cascade')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('operational_data');
    }
};