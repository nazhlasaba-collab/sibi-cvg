<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected string $table = 'sector_uds';

    public function up(): void
    {
        Schema::connection('sibi')->create($this->table, function (Blueprint $table) {
            $table->integer('id_sector_ud')->primary();
            $table->char('cod_sector_uds', 3)->nullable();
            $table->string('nombre_sector_uds', 50)->nullable();

           
            $table->integer('idparroquia')->nullable()->index();

            $table->unique(
                ['idparroquia', 'cod_sector_uds'],
                'sector_uds_parroquia_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};