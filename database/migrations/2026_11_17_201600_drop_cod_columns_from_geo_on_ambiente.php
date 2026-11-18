<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        $this->keepCodeThenDrop('states', 'cod_state');
        $this->keepCodeThenDrop('municipalities', 'cod_municipality');
        $this->keepCodeThenDrop('parishes', 'cod_parish');
        $this->keepCodeThenDrop('sectors', 'cod_sector');
    }

    public function down(): void
    {
    }

    protected function keepCodeThenDrop(string $table, string $column): void
    {
        $schema = Schema::connection('ambiente');

        if (! $schema->hasTable($table) || ! $schema->hasColumn($table, $column)) {
            return;
        }

        if ($schema->hasColumn($table, 'code')) {
            DB::connection('ambiente')->statement("
                UPDATE {$table}
                SET code = {$column}
                WHERE (code IS NULL OR code = '')
                  AND {$column} IS NOT NULL
                  AND {$column} <> ''
            ");
        }

        $schema->table($table, function (Blueprint $table) use ($column) {
            $table->dropColumn($column);
        });
    }
};
