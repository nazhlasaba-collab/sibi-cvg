<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('occupants', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('person_id', 12);
            $table->unsignedBigInteger('benefaction_id');

            $table->index('person_id');
            $table->index('benefaction_id');

            $table->foreign('person_id')
                ->references('person_id')->on('people')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('benefaction_id')
                ->references('id')->on('benefactions')
                ->onUpdate('cascade')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('occupants');
    }
};