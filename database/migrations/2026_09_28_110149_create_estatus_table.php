<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estatus', function (Blueprint $table) {
            // serial en PostgreSQL = increments en Laravel (32 bits)
            $table->increments('id_estatus');

            $table->string('nombre_estatus', 70)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estatus');
    }
};