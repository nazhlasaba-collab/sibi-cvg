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
            $table->smallInteger('id_ud');
            $table->smallInteger('id_ctu');

            $table->primary(['id_ud', 'id_ctu']);

            $table->foreign('id_ud')
                  ->references('id_sector_ud')->on('sector_uds')
                  ->onDelete('cascade');

            $table->foreign('id_ctu')
                  ->references('id')->on('ctus')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};
