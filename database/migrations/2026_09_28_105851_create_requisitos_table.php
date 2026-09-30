<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requisitos', function (Blueprint $table) {
            $table->smallInteger('id_requisitos')->primary();
            $table->text('requisitos')->nullable();
            $table->string('tipo_persona', 20)->nullable();
            $table->char('indispensable', 1)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisitos');
    }
};
