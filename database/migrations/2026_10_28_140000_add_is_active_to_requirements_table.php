<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('requirements') && ! $schema->hasColumn('requirements', 'is_active')) {
            $schema->table('requirements', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('requirements') && $schema->hasColumn('requirements', 'is_active')) {
            $schema->table('requirements', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
