<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('sibi')->hasTable('application_types')) {
            Schema::connection('sibi')->create('application_types', function (Blueprint $table) {
                $table->smallIncrements('id');
                $table->string('name', 50)->nullable();
            });
        }

        DB::connection('sibi')->table('application_types')->upsert(
            [
                ['id' => 1, 'name' => 'Urbano'],
                ['id' => 2, 'name' => 'Rural'],
            ],
            ['id'],
            ['name']
        );
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('application_types');
    }
};
