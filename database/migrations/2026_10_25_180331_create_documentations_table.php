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
        Schema::create('documentations', function (Blueprint $table) {
            $table->id(); 
            
            //Fk
            $table->unsignedSmallInteger('application_id'); 
            $table->unsignedSmallInteger('format_id');
            
            $table->text('document');
            $table->string('reviewed_by')->nullable();
            $table->string('sent_to_notary')->nullable();
            $table->date('review_date')->nullable();
            $table->date('sent_to_notary_date')->nullable(); 
            $table->date('revision_date')->nullable(); 
            $table->string('observations', 100)->nullable(); 
            
            
            $table->unsignedInteger('created_by_user_id')->nullable(); 
            $table->date('generation_date')->nullable(); 
            $table->string('generation_time', 10)->nullable(); 
            $table->unsignedInteger('reviewed_by_user_id')->nullable();
            $table->unsignedInteger('notarized_by_user_id')->nullable();
        
            $table->char('is_notarized', 1)->nullable(); 

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documentations');
    }
};