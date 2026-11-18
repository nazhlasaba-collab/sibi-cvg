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

        if (! $schema->hasTable('legal_tradition_sectors') || $schema->hasColumn('legal_tradition_sectors', 'status')) {
            return;
        }

        $schema->table('legal_tradition_sectors', function (Blueprint $table) {
            $table->string('status', 20)->default('active');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('legal_tradition_sectors') || ! $schema->hasColumn('legal_tradition_sectors', 'status')) {
            return;
        }

        $schema->table('legal_tradition_sectors', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
