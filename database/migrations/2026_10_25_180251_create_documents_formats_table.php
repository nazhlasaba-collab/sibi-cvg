<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_formats', function (Blueprint $table) {
            $table->id('format_id'); 
            $table->text('paragraph');
            $table->date('start_date');
            $table->char('format_type', 1); 
            $table->char('status', 1)->nullable(); 
            $table->date('update_date')->nullable(); 
            $table->char('form', 1);
            
           
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_formats');
    }
};