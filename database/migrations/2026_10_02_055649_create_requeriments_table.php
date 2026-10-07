<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('requirements')) {
            Schema::create('requirements', function (Blueprint $table) {
                $table->increments('id');
                $table->text('description')->nullable();
                $table->string('person_type', 20)->nullable();  // 'N' / 'J'
                $table->char('is_required', 1)->nullable();      // 'Y' / 'N' o '1' / '0'
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('requirements');
    }
};