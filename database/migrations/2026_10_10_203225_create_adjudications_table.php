<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('sibi')->hasTable('adjudications')) {
            Schema::connection('sibi')->create('adjudications', function (Blueprint $table) {
                $table->smallIncrements('id');
                $table->string('name', 70)->nullable();
            });
        }

        DB::connection('sibi')->table('adjudications')->upsert(
            [
                ['id' => 1, 'name' => 'Venta Común'],
                ['id' => 2, 'name' => 'Venta a Contado'],
                ['id' => 3, 'name' => 'No Aplica'],
            ],
            ['id'],
            ['name']
        );
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('adjudications');
    }
};
