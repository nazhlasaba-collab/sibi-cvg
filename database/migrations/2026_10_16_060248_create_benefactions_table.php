<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('benefactions', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('inspection_id')->nullable();
            $table->unsignedBigInteger('occupant_id')->nullable();
            $table->string('occupant_occupation', 2)->nullable();
            $table->string('owner_address', 50)->nullable();
            $table->text('description')->nullable();

            $table->index('inspection_id');
            $table->index('occupant_id');

            $table->foreign('inspection_id')
                ->references('id')
                ->on('inspections')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('benefactions');
    }
};