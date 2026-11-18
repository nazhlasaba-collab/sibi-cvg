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

        if ($schema->hasTable('authorities') && $schema->hasColumn('authorities', 'id_number')) {
            $schema->table('authorities', function (Blueprint $table) {
                $table->dropColumn('id_number');
            });
        }
    }

    public function down(): void
    {
    }
};
