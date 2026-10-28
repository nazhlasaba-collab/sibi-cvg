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

        $schema->table('cadastral_codes', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('cadastral_codes', 'ctu_code')) {
                $table->string('ctu_code', 20)->nullable();
            }
            if (! $schema->hasColumn('cadastral_codes', 'neighborhood_code')) {
                $table->string('neighborhood_code', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        $schema->table('cadastral_codes', function (Blueprint $table) use ($schema) {
            $drop = array_values(array_filter(
                ['ctu_code', 'neighborhood_code'],
                fn (string $column) => $schema->hasColumn('cadastral_codes', $column)
            ));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
