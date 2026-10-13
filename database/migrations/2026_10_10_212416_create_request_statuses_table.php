<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('request_statuses')) {
            Schema::create('request_statuses', function (Blueprint $table) {
                // ========== PRIMARY KEY (composite) ==========
                // request_number como string(20) para coincidir con requests.request_number
                $table->string('request_number', 20);
                $table->unsignedInteger('status_id');

                // ========== DATA ==========
                $table->date('date')->nullable();
                $table->string('observation', 255)->nullable();

                // ========== PRIMARY KEY (composite) ==========
                $table->primary(['request_number', 'status_id']);

                // ========== FOREIGN KEYS ==========
                $table->foreign('request_number')
                      ->references('request_number')->on('requests')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                $table->foreign('status_id')
                      ->references('id')->on('statuses')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // ========== INDEXES ==========
                $table->index('request_number');
                $table->index('status_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('request_statuses');
    }
};