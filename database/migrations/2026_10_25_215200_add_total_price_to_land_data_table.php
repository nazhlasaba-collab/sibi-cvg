<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->table('land_data', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('land_data', 'total_price')) {
                $table->double('total_price')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('land_data', function (Blueprint $table) {
            if (Schema::connection('sibi')->hasColumn('land_data', 'total_price')) {
                $table->dropColumn('total_price');
            }
        });
    }
};
