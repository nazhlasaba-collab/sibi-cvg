<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('sibi')->hasTable('ctu_sectors')) {
            return;
        }

        Schema::connection('sibi')->create('ctu_sectors', function (Blueprint $table) {
            $table->unsignedBigInteger('ctu_id');
            $table->unsignedBigInteger('sector_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['ctu_id', 'sector_id']);

            $table->foreign('ctu_id')
                ->references('id')->on('ctus')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('ctu_sectors');
    }
};
