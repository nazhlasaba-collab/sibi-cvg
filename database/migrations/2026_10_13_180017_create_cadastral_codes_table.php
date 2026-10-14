<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected string $table = 'cadastral_codes';

    public function up(): void
    {
        if (Schema::connection('sibi')->hasTable($this->table)) {
            return;
        }

        Schema::connection('sibi')->create($this->table, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('amb', 3)->nullable();
            $table->string('manz', 4)->nullable();
            $table->string('par', 4)->nullable();
            $table->string('sbp', 3)->nullable();
            $table->string('niv', 3)->nullable();
            $table->string('und', 3)->nullable();

            $table->unsignedBigInteger('inspection_id')->nullable();
            $table->integer('sector_id')->nullable();
            $table->unsignedBigInteger('neighborhood_id')->nullable();

            $table->foreign('inspection_id', 'cadastral_codes_inspection_id_foreign')
                  ->references('id')->on('inspections')
                  ->nullOnDelete();

            $table->foreign('sector_id', 'cadastral_codes_sector_id_foreign')
                  ->references('id')->on('sector_uds')
                  ->nullOnDelete();

            $table->foreign('neighborhood_id', 'cadastral_codes_neighborhood_id_foreign')
                  ->references('id')->on('neighborhoods')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};
