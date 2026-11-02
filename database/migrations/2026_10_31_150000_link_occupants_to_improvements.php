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

        DB::connection('sibi')->statement('
            ALTER TABLE occupants
            ALTER COLUMN benefaction_id DROP NOT NULL
        ');

        if (! $schema->hasColumn('occupants', 'improvement_id')) {
            $schema->table('occupants', function (Blueprint $table) {
                $table->unsignedBigInteger('improvement_id')->nullable();
                $table->foreign('improvement_id')
                    ->references('id')->on('improvements')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
                $table->unique('improvement_id');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('occupants', function (Blueprint $table) {
            $table->dropUnique(['improvement_id']);
            $table->dropForeign(['improvement_id']);
            $table->dropColumn('improvement_id');
        });

        DB::connection('sibi')->statement('
            ALTER TABLE occupants
            ALTER COLUMN benefaction_id SET NOT NULL
        ');
    }
};
