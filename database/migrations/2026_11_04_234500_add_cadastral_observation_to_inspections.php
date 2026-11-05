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

        if ($schema->hasColumn('inspections', 'cadastral_observation')) {
            return;
        }

        $schema->table('inspections', function (Blueprint $table) {
            $table->boolean('cadastral_observation')->default(false);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasColumn('inspections', 'cadastral_observation')) {
            return;
        }

        $schema->table('inspections', function (Blueprint $table) {
            $table->dropColumn('cadastral_observation');
        });
    }
};
