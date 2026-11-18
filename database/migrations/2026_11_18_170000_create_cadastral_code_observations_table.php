<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('cadastral_code_observations', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('inspection_id');
            $table->string('application_id', 20);
            $table->string('source_application_id', 20);
            $table->unsignedBigInteger('source_inspection_id')->nullable();
            $table->unsignedBigInteger('source_cadastral_code_id')->nullable();

            $table->string('state_code', 2)->nullable();
            $table->string('municipality_code', 2)->nullable();
            $table->string('parish_code', 2)->nullable();
            $table->string('sector_code', 4)->nullable();
            $table->string('ctu_code', 20)->nullable();
            $table->string('neighborhood_code', 20)->nullable();
            $table->string('amb', 3)->nullable();
            $table->string('manz', 4)->nullable();
            $table->string('par', 4)->nullable();
            $table->string('sbp', 3)->nullable();
            $table->string('niv', 3)->nullable();
            $table->string('und', 3)->nullable();
            $table->unsignedBigInteger('sector_id')->nullable();
            $table->unsignedBigInteger('neighborhood_id')->nullable();

            $table->unique('inspection_id');
            $table->index('application_id');
            $table->index('source_application_id');

            $table->foreign('inspection_id')
                ->references('id')->on('inspections')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('cadastral_code_observations');
    }
};
