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

        if (! $schema->hasTable('registry_sectors') || $schema->hasColumn('registry_sectors', 'status')) {
            return;
        }

        $schema->table('registry_sectors', function (Blueprint $table) {
            $table->string('status', 20)->default('active');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('registry_sectors') || ! $schema->hasColumn('registry_sectors', 'status')) {
            return;
        }

        $schema->table('registry_sectors', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
