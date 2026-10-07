<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('regularization_types')) {
            Schema::create('regularization_types', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 70)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regularization_types');
    }
};