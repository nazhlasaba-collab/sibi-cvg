<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('authorities')) {
            return;
        }

        $schema->table('authorities', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('authorities', 'last_name')) {
                $table->string('last_name', 150)->nullable()->after('name');
            }
            if (! Schema::connection('sibi')->hasColumn('authorities', 'cedula_prefix')) {
                $table->char('cedula_prefix', 1)->nullable()->after('name');
            }
            if (! Schema::connection('sibi')->hasColumn('authorities', 'cedula')) {
                $table->string('cedula', 20)->nullable()->after('cedula_prefix');
            }
        });

        if (! $schema->hasColumn('authorities', 'id_number')) {
            return;
        }

        $rows = DB::connection('sibi')->table('authorities')
            ->where(function ($query) {
                $query->whereNull('cedula')->orWhere('cedula', '');
            })
            ->whereNotNull('id_number')
            ->get(['id', 'id_number']);

        foreach ($rows as $row) {
            [$prefix, $number] = $this->splitIdentity($row->id_number);
            if ($number === '') {
                continue;
            }

            DB::connection('sibi')->table('authorities')->where('id', $row->id)->update([
                'cedula_prefix' => $prefix,
                'cedula' => $number,
            ]);
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('authorities')) {
            return;
        }

        $schema->table('authorities', function (Blueprint $table) {
            foreach (['last_name', 'cedula_prefix', 'cedula'] as $column) {
                if (Schema::connection('sibi')->hasColumn('authorities', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    protected function splitIdentity(?string $value): array
    {
        $value = trim((string) $value);
        $prefix = null;

        if (preg_match('/^([VEJPG])[\s\-\.]*(.*)$/iu', $value, $matches)) {
            $prefix = strtoupper($matches[1]);
            $value = $matches[2];
        }

        $number = preg_replace('/\D/', '', $value) ?? '';

        return [$prefix, $number];
    }
};
