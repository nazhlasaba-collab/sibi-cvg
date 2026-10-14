<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected string $table = 'uds_ctu';

    public function up(): void
    {
        if (Schema::connection('sibi')->hasTable($this->table)) {
            return;
        }

        Schema::connection('sibi')->create($this->table, function (Blueprint $table) {
            $table->integer('id_ud');
            $table->unsignedBigInteger('id_ctu');

            $table->primary(['id_ud', 'id_ctu']);

            $table->foreign('id_ud')
                  ->references('id')->on('sector_uds')
                  ->cascadeOnDelete();

            $table->foreign('id_ctu')
                  ->references('id')->on('ctus')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};
