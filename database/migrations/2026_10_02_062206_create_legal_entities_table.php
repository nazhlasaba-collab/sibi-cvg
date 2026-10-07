<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('legal_entities')) {
            Schema::create('legal_entities', function (Blueprint $table) {
                $table->increments('id');

                // Foreign key to people
                $table->string('person_id', 12)->nullable();

                // Company data
                $table->string('business_name', 150)->nullable();
                $table->string('tax_id', 15)->nullable();
                $table->char('tax_id_prefix', 1)->nullable();
                $table->string('tax_id_number', 9)->nullable();

                // Legal representative
                $table->string('representative_name', 100)->nullable();
                $table->string('representative_id', 12)->nullable();
                $table->string('representative_position', 50)->nullable();

                // Contact
                $table->string('company_phone', 30)->nullable();
                $table->string('company_email', 100)->nullable();
                $table->string('fiscal_address', 250)->nullable();

                // Commercial registry
                $table->date('incorporation_date')->nullable();
                $table->string('commercial_registry', 50)->nullable();
                $table->string('volume', 20)->nullable();

                // Audit
                $table->integer('user_id')->nullable();
                $table->boolean('is_active')->default(true);

                // Foreign key
                $table->foreign('person_id')
                      ->references('person_id')->on('people')
                      ->onUpdate('cascade')
                      ->onDelete('cascade');

                // Indexes
                $table->index('tax_id');
                $table->index('business_name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_entities');
    }
};
