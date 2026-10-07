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
                // Composite primary key
                $table->integer('request_number');
                $table->unsignedInteger('status_id');

                // Data
                $table->date('date')->nullable();
                $table->string('observation', 255)->nullable();

                // ========== PRIMARY KEY (composite) ==========
                $table->primary(['request_number', 'status_id']);

                // ========== FOREIGN KEYS ==========
                // Uncomment when 'requests' table is ready
                // $table->foreign('request_number')
                //       ->references('request_number')->on('requests')
                //       ->onUpdate('cascade')
                //       ->onDelete('cascade');

                $table->foreign('status_id')
                      ->references('id')->on('statuses')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // Indexes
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