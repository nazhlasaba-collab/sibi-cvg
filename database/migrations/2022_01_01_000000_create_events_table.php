<?php

use App\Http\Controllers\ApiController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre del evento.');
            $table->text('description')->nullable()->comment('Descripción del evento.');
            $table->date('date_init')->nullable()->comment('Fecha inicial del evento.');
            $table->date('date_end')->nullable()->comment('Fecha final del evento.');
            $table->time('hour_init')->nullable()->comment('Hora inicial del evento.');
            $table->time('hour_end')->nullable()->comment('Hora final del evento.');
            $table->date('reg_date_init')->nullable()->comment('Fecha inicial del registro en el evento.');
            $table->date('reg_date_end')->nullable()->comment('Fecha final del registro del evento.');
            $table->time('reg_hour_init')->nullable()->comment('Hora inicial del registro en el evento.');
            $table->time('reg_hour_end')->nullable()->comment('Hora final del registro del evento.');
            $table->enum('status', [
                ApiController::ACTIVE,
                ApiController::INACTIVE
            ])->default(ApiController::INACTIVE)->comment('True si está activo, False si está inactivo.');
            $table->enum('principal', [
                ApiController::ACTIVE,
                ApiController::INACTIVE
            ])->default(ApiController::INACTIVE)
            ->comment('True si está activo, False si está inactivo (sirve para identeficar el único registro con principal activo en la tabla events).');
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
        Schema::dropIfExists('events');
    }
};
