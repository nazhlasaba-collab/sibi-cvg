<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('benefactions', function (Blueprint $table) {
           
            $table->id();
            
            $table->unsignedBigInteger('inspection_id')->nullable();
            $table->foreign('inspection_id')
                  ->references('id')
                  ->on('inspections')
                  ->onDelete('set null'); 
            
            
            $table->unsignedBigInteger('occupant_id')->nullable();
        
            
            $table->string('occupant_occupation', 2)->nullable();
            
           
            $table->string('owner_address', 50)->nullable();
            
           
            $table->text('description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('benefactions');
    }
};