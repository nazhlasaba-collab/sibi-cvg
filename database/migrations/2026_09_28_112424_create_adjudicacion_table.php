<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjudicacion', function (Blueprint $table) {
            $table->increments('id_adjudicacion');              // serial en PostgreSQL
            $table->string('nombre_adjudicacion', 70)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjudicacion');
    }
};