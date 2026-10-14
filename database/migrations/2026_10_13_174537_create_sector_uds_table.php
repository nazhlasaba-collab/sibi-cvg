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
            $table->integer('id')->primary();
            $table->char('code', 3)->nullable();
            $table->string('name', 50)->nullable();

            $table->unsignedBigInteger('parish_id')->nullable()->index();

            $table->foreign('parish_id')
                ->references('id')
                ->on('parishes')
                ->cascadeOnDelete();

            $table->unique(
                ['parish_id', 'code'],
                'sector_uds_parish_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists($this->table);
    }
};