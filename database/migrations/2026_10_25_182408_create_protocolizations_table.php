<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protocolizations', function (Blueprint $table) {
            $table->id('protocolization_id'); 
            
             //FK
            $table->unsignedBigInteger('id')->nullable(); 
            
            $table->date('date')->nullable();
            $table->string('registration_number')->nullable(); 
            $table->string('volume', 8)->nullable(); 
            $table->string('protocol', 30)->nullable(); 
            $table->string('registry_entry', 30)->nullable(); 
            $table->string('registered', 30)->nullable(); 
            $table->string('folio', 30)->nullable(); 
            $table->string('quarter', 12)->nullable(); 
            $table->string('year', 4)->nullable(); 
            $table->string('municipality', 60)->nullable(); 
            $table->string('office', 60)->nullable();
            

            $table->unsignedInteger('protocolized_by_user_id')->nullable(); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protocolizations');
    }
};