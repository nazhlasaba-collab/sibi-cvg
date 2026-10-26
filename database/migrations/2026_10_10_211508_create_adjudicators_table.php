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

        if ($schema->hasTable('adjudicators')) {
            return;
        }

        $schema->create('adjudicators', function (Blueprint $table) {
            $table->increments('id');

            $table->string('request_number', 20);
            $table->string('person_id', 12);

            $table->foreign('request_number')
                ->references('request_number')->on('requests')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('person_id')
                ->references('person_id')->on('people')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->index('request_number');
            $table->index('person_id');
        });

        DB::connection('sibi')->statement('
            CREATE UNIQUE INDEX adjudicators_unique
            ON adjudicators (request_number, person_id)
        ');
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('adjudicators');
    }
};
