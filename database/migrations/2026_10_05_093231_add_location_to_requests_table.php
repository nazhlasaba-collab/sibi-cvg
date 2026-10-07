<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('sibi')->table('requests', function (Blueprint $table) {
            $table->unsignedBigInteger('state_id')->nullable()->after('person_id');
            $table->unsignedBigInteger('municipality_id')->nullable()->after('state_id');
            $table->unsignedBigInteger('parish_id')->nullable()->after('municipality_id');
            $table->unsignedBigInteger('sector_id')->nullable()->after('parish_id');
            $table->unsignedBigInteger('neighborhood_id')->nullable()->after('sector_id');
            $table->string('manzana', 50)->nullable();
            $table->string('sector_text', 100)->nullable();
            $table->string('parcela', 50)->nullable();
            $table->string('urb_o_sector', 150)->nullable();

            $table->index(['state_id', 'municipality_id', 'parish_id'], 'requests_location_idx');
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('requests', function (Blueprint $table) {
            $table->dropIndex('requests_location_idx');
            $table->dropColumn([
                'state_id', 'municipality_id', 'parish_id',
                'sector_id', 'neighborhood_id',
                'manzana', 'sector_text', 'parcela', 'urb_o_sector',
            ]);
        });
    }
};