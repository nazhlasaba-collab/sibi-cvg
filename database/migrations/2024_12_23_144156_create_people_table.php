<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\ApiController;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id')->comment('Referencia a la tabla de eventos');
            $table->foreign('event_id')->references('id')->on('events')->onDelete('cascade');
            $table->string('dni')->unique()->comment('DNI');
            $table->string('name')->comment('Nombre de la persona');
            $table->string('lastname')->comment('Apellido de la persona');
            $table->string('email')->unique()->nullable()->comment('Correo electrónico de la persona');
            $table->string('phone')->nullable()->comment('Teléfono de la persona');
            $table->text('address')->nullable()->comment('Dirección de la persona');
            $table->date('birthdate')->nullable()->comment('Fecha de nacimiento de la persona');
            $table->string('bloodtype')->nullable()->comment('Tipo de sangre de la persona');
            $table->string('profession')->nullable()->comment('Profesion de la persona');
            $table->string('gender')->nullable()->comment('Género de la persona');
            $table->string('name_user_created')->nullable()->comment('Usuario que realizo la creación.');
            $table->string('name_user_updated')->nullable()->comment('Usuario que realizó la última modificación.');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
