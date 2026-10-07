<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('people')) {
            Schema::create('people', function (Blueprint $table) {
                // Primary key: national ID or tax ID (V-12345678 / J-12345678)
                $table->string('person_id', 12)->primary();

                // Personal data
                $table->string('first_name', 50)->nullable();
                $table->string('last_name', 50)->nullable();
                $table->string('marital_status', 20)->nullable();
                $table->string('address', 250)->nullable();
                $table->string('alternate_address', 250)->nullable();
                $table->string('nationality', 20)->nullable();
                $table->string('occupation', 50)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('gender', 20)->nullable();
                $table->date('birth_date')->nullable();
                $table->integer('user_id')->nullable();

                // Tax ID (RIF)
                $table->char('tax_id_prefix', 1)->nullable();
                $table->string('tax_id', 9)->nullable();

                // Person type: 'N' Natural / 'J' Legal
                $table->char('person_type', 1)->nullable()->default('N');

                // Indexes
                $table->index('person_type');
                $table->index('tax_id');
                $table->index('first_name');
                $table->index('last_name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
