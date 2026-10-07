<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sibi')->create('neighborhoods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->nullable();
            $table->string('name', 50);

            $table->timestamps();

            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('neighborhoods');
    }
};
