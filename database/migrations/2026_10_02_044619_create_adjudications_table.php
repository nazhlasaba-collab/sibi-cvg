<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('adjudications')) {
            Schema::create('adjudications', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 70)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('adjudications');
    }
};