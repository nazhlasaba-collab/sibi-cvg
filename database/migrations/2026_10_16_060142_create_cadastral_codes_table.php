<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('cadastral_codes', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('amb', 3)->nullable();
            $table->string('manz', 4)->nullable();
            $table->string('par', 4)->nullable();
            $table->string('sbp', 3)->nullable();
            $table->string('niv', 3)->nullable();
            $table->string('und', 3)->nullable();

            $table->unsignedBigInteger('inspection_id')->nullable();
            $table->unsignedBigInteger('sector_id')->nullable();
            $table->unsignedBigInteger('neighborhood_id')->nullable();

            $table->index('inspection_id');
            $table->index('sector_id');
            $table->index('neighborhood_id');

            // Índice único sobre la combinación de los 6 campos del código
            // para garantizar unicidad a nivel BD (además de la validación en PHP).
            $table->unique(
                ['amb', 'manz', 'par', 'sbp', 'niv', 'und'],
                'cadastral_codes_code_unique'
            );

            $table->foreign('inspection_id')
                ->references('id')->on('inspections')
                ->onDelete('set null');

            $table->foreign('sector_id')
                ->references('id')->on('sector_uds')
                ->onDelete('set null');

            $table->foreign('neighborhood_id')
                ->references('id')->on('neighborhoods')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('cadastral_codes');
    }
};