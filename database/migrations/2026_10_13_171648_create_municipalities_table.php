<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sibi')->create('municipalities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255)->comment('Nombre del tipo de los municipios.');
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnDelete()->comment('Id del estado.');
            $table->string('status', 255)->default('active')->comment('True si está activo, False si está inactivo.');
            $table->string('name_user_created', 255)->nullable()->comment('Usuario que realizo la creación.');
            $table->string('name_user_updated', 255)->nullable()->comment('Usuario que realizó la última modificación.');
            $table->timestamp('created_at', 0)->nullable();
            $table->timestamp('updated_at', 0)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('municipalities');
    }
};
