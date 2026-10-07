<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('families')) {
            Schema::create('families', function (Blueprint $table) {
                $table->increments('id');

                $table->string('request_number', 20);           // FK to requests
                $table->string('person_id', 12);                // Main person
                $table->string('family_person_id', 12);         // Family member
                $table->unsignedInteger('relationship_id')->nullable();

                // ========== FOREIGN KEYS ==========

                $table->foreign('request_number')
                      ->references('request_number')->on('requests')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                $table->foreign('person_id')
                      ->references('person_id')->on('people')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                $table->foreign('family_person_id')
                      ->references('person_id')->on('people')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                $table->foreign('relationship_id')
                      ->references('id')->on('relationships')
                      ->onUpdate('cascade')
                      ->onDelete('set null');

                // Indexes
                $table->index('request_number');
                $table->index('person_id');
                $table->index('family_person_id');
            });

            // Prevent duplicate family members in the same request
            DB::statement("
                CREATE UNIQUE INDEX families_unique
                ON families (request_number, family_person_id)
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('families');
    }
};