<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->create('coordinators', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->string('status', 20)->default('active');
            $table->string('name_user_created', 100)->nullable();
            $table->string('name_user_updated', 100)->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('coordinators');
    }
};