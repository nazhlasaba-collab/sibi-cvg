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

        if (! $schema->hasColumn('improvements', 'occupant_occupation')) {
            $schema->table('improvements', function (Blueprint $table) {
                $table->string('occupant_occupation', 2)->nullable();
            });
        }

        DB::connection('sibi')->statement('
            ALTER TABLE improvements
            DROP CONSTRAINT IF EXISTS improvements_occupant_occupation_check
        ');

        DB::connection('sibi')->statement("
            ALTER TABLE improvements
            ADD CONSTRAINT improvements_occupant_occupation_check
            CHECK (occupant_occupation IS NULL OR occupant_occupation IN ('PR', 'NP', 'AR', 'AC', 'OT'))
        ");
    }

    public function down(): void
    {
        DB::connection('sibi')->statement('
            ALTER TABLE improvements
            DROP CONSTRAINT IF EXISTS improvements_occupant_occupation_check
        ');

        Schema::connection('sibi')->table('improvements', function (Blueprint $table) {
            $table->dropColumn('occupant_occupation');
        });
    }
};
