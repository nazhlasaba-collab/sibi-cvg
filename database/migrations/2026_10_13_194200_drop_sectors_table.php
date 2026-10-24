<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sibi')->dropIfExists('sectors');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('sectors')) {
            $schema->create('sectors', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('code', 3)->nullable();
                $table->string('name', 50)->nullable();
                $table->unsignedBigInteger('parish_id')->nullable();
                $table->timestamps();
            });
        }
    }
};
