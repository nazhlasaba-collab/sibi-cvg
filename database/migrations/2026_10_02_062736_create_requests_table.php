<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('requests')) {
            Schema::create('requests', function (Blueprint $table) {
                // Primary key (varchar, custom format like '2012SU1')
                $table->string('request_number', 20)->primary();

                // Main applicant - UNIQUE: one person can be main applicant of only one request
                $table->string('person_id', 12)->nullable()->unique();

                // Foreign keys to catalogs
                $table->unsignedInteger('ctu_id')->nullable();
                $table->unsignedInteger('regularization_type_id')->nullable();
                $table->unsignedInteger('adjudication_id')->nullable();
                $table->unsignedInteger('request_type_id')->nullable();

                // Request data
                $table->text('notes')->nullable();
                $table->date('date')->nullable();
                $table->date('registration_start_date')->nullable();
                $table->date('registration_end_date')->nullable();

                // ========== FOREIGN KEYS ==========

                $table->foreign('person_id')
                      ->references('person_id')->on('people')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('ctu_id')
                      ->references('id')->on('ctus')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('regularization_type_id')
                      ->references('id')->on('regularization_types')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('adjudication_id')
                      ->references('id')->on('adjudications')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                $table->foreign('request_type_id')
                      ->references('id')->on('request_types')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                // Indexes
                $table->index('ctu_id');
                $table->index('regularization_type_id');
                $table->index('adjudication_id');
                $table->index('request_type_id');
                $table->index('date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};