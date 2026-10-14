<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected string $table = 'neighborhoods';

    public function up(): void
    {
        if (Schema::connection('sibi')->hasTable($this->table)) {
            return;
        }

        Schema::connection('sibi')->create($this->table, function (Blueprint $table) {
            $table->string('code', 3);
            $table->string('name', 50);
            $table->integer('sector_ud_id');
            $table->increments('id');

            $table->primary('id');

            $table->foreign('sector_ud_id', 'neighborhoods_sector_ud_id_foreign')
                  ->references('id')->on('sector_uds')
                  ->cascadeOnUpdate()
                  ->cascadeOnDelete();
        });

        DB::connection('sibi')->statement("COMMENT ON TABLE neighborhoods IS 'store neighborhood codes'");
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};