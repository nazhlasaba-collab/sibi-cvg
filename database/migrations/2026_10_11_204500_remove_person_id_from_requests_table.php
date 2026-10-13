<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('people') || ! $schema->hasTable('requests')) {
            return;
        }

        if (! $schema->hasColumn('people', 'request_number')) {
            $schema->table('people', function (Blueprint $table) {
                $table->string('request_number', 20)->nullable()->unique();
            });
        }

        if ($schema->hasColumn('requests', 'person_id')) {
            DB::connection('sibi')->statement('
                UPDATE people AS p
                SET request_number = r.request_number
                FROM requests AS r
                WHERE r.person_id = p.person_id
                  AND r.person_id IS NOT NULL
            ');

            DB::connection('sibi')->statement('ALTER TABLE requests DROP COLUMN person_id CASCADE');
        }

        if (! $this->foreignKeyExists('people', 'request_number')) {
            $schema->table('people', function (Blueprint $table) {
                $table->foreign('request_number')
                    ->references('request_number')->on('requests')
                    ->onUpdate('cascade')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('people') || ! $schema->hasTable('requests')) {
            return;
        }

        if (! $schema->hasColumn('requests', 'person_id')) {
            $schema->table('requests', function (Blueprint $table) {
                $table->string('person_id', 12)->nullable()->unique();
                $table->foreign('person_id')
                    ->references('person_id')->on('people')
                    ->onUpdate('cascade')
                    ->onDelete('set null');
            });
        }

        if ($schema->hasColumn('people', 'request_number')) {
            DB::connection('sibi')->statement('
                UPDATE requests AS r
                SET person_id = p.person_id
                FROM people AS p
                WHERE p.request_number = r.request_number
                  AND p.request_number IS NOT NULL
            ');

            $schema->table('people', function (Blueprint $table) {
                $table->dropForeign(['request_number']);
                $table->dropColumn('request_number');
            });
        }
    }

    protected function foreignKeyExists(string $table, string $column): bool
    {
        $row = DB::connection('sibi')->selectOne(
            "SELECT 1
             FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage kcu
               ON tc.constraint_name = kcu.constraint_name
              AND tc.table_schema = kcu.table_schema
             WHERE tc.constraint_type = 'FOREIGN KEY'
               AND tc.table_schema = current_schema()
               AND tc.table_name = ?
               AND kcu.column_name = ?
             LIMIT 1",
            [$table, $column]
        );

        return $row !== null;
    }
};
