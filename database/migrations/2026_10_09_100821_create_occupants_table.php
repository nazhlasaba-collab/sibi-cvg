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
        Schema::create('occupants', function (Blueprint $table) {
            // ID propio de la tabla ocupante (serial/integer)
            $table->id();
            
            // --- LLAVE FORÁNEA A PEOPLE ---
            // 'person_id' de people. 
            // Nota: En tu respaldo SQL, 'people' usa 'person_id' como PK (varchar 12), no un 'id' numérico.
            // Por eso usamos string en lugar de unsignedBigInteger.
            $table->string('person_id', 12);
            $table->foreign('person_id')
                  ->references('person_id')
                  ->on('people')
                  ->onDelete('cascade') // Si se borra la persona, se borra su registro de ocupante.
                  ->onUpdate('cascade');

            // --- LLAVE FORÁNEA A BENEFACTIONS ---
            // 'id_bienhechuria' -> benefaction_id
            $table->unsignedBigInteger('benefaction_id');
            $table->foreign('benefaction_id')
                  ->references('id')
                  ->on('benefactions')
                  ->onDelete('cascade') // Si se borra la bienhechuría, se borra el registro de ocupante.
                  ->onUpdate('cascade');

            // Opcional: Si quieres evitar que una misma persona esté duplicada 
            // en la misma bienhechuría, puedes agregar un índice único:
            // $table->unique(['person_id', 'benefaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('occupants');
    }
};
