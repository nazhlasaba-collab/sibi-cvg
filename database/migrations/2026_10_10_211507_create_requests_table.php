<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('sibi')->hasTable('requests')) {
            Schema::connection('sibi')->create('requests', function (Blueprint $table) {
                // Primary key (varchar, custom format like '2012SU1')
                $table->string('request_number', 20)->primary();

                // FK to ctus (sigue serial)
                $table->unsignedInteger('ctu_id')->nullable();

                // FK to catálogos con PK string
                $table->unsignedSmallInteger('regularization_type_id')->nullable();
                $table->unsignedSmallInteger('adjudication_id')->nullable();
                $table->unsignedSmallInteger('request_type_id')->nullable();

                // Request data
                $table->text('notes')->nullable();
                $table->date('date')->nullable();
                $table->date('registration_start_date')->nullable();
                $table->date('registration_end_date')->nullable();

                $table->unsignedBigInteger('state_id')->nullable();
                $table->unsignedBigInteger('municipality_id')->nullable();
                $table->unsignedBigInteger('parish_id')->nullable();
                $table->unsignedBigInteger('sector_id')->nullable();
                $table->unsignedBigInteger('neighborhood_id')->nullable();
                $table->string('manzana', 50)->nullable();
                $table->string('sector_text', 100)->nullable();
                $table->string('parcela', 50)->nullable();
                $table->string('urb_o_sector', 150)->nullable();

                // ========== FOREIGN KEYS ==========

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
                      ->references('id')->on('application_types')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                // Indexes
                $table->index('ctu_id');
                $table->index('regularization_type_id');
                $table->index('adjudication_id');
                $table->index('request_type_id');
                $table->index('date');
                $table->index(['state_id', 'municipality_id', 'parish_id'], 'requests_location_idx');
            });
        }

        $schema = Schema::connection('sibi');
        if ($schema->hasTable('requests') && ! $schema->hasColumn('requests', 'state_id')) {
            $schema->table('requests', function (Blueprint $table) {
                $table->unsignedBigInteger('state_id')->nullable();
                $table->unsignedBigInteger('municipality_id')->nullable();
                $table->unsignedBigInteger('parish_id')->nullable();
                $table->unsignedBigInteger('sector_id')->nullable();
                $table->unsignedBigInteger('neighborhood_id')->nullable();
                $table->string('manzana', 50)->nullable();
                $table->string('sector_text', 100)->nullable();
                $table->string('parcela', 50)->nullable();
                $table->string('urb_o_sector', 150)->nullable();
                $table->index(['state_id', 'municipality_id', 'parish_id'], 'requests_location_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('requests');
    }
};
