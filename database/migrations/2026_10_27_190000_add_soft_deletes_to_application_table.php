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

        if ($schema->hasTable('application') && ! $schema->hasColumn('application', 'deleted_at')) {
            $schema->table('application', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('application') && $schema->hasColumn('application', 'deleted_at')) {
            $schema->table('application', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
