<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->table('statuses', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('statuses', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('statuses', function (Blueprint $table) {
            if (Schema::connection('sibi')->hasColumn('statuses', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
