<?php
// database/migrations/xxxx_xx_xx_xxxxxx_create_request_requirements_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 20);
            $table->unsignedBigInteger('requirement_id');
            $table->boolean('checked')->default(false);
            $table->timestamps();

            $table->unique(['request_number', 'requirement_id']);

            $table->foreign('request_number')
                  ->references('request_number')->on('requests')
                  ->onDelete('cascade');

            $table->foreign('requirement_id')
                  ->references('id')->on('requirements')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_requirements');
    }
};