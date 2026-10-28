<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('request_requirements') && ! $schema->hasTable('application_expedients')) {
            DB::connection('sibi')->statement(
                'ALTER TABLE request_requirements RENAME TO application_expedients'
            );
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if ($schema->hasTable('application_expedients') && ! $schema->hasTable('request_requirements')) {
            DB::connection('sibi')->statement(
                'ALTER TABLE application_expedients RENAME TO request_requirements'
            );
        }
    }
};
