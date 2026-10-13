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

        if (! $schema->hasTable('request_requirements')) {
            $schema->create('request_requirements', function (Blueprint $table) {
                $table->unsignedBigInteger('requirement_id');
                $table->string('request_number', 20);
                $table->unsignedBigInteger('user_id')->nullable();

                $table->primary(['requirement_id', 'request_number']);

                $table->foreign('request_number')
                      ->references('request_number')->on('requests')
                      ->onDelete('cascade');

                $table->foreign('requirement_id')
                      ->references('id')->on('requirements')
                      ->onDelete('cascade');
            });

            return;
        }

        if (! $schema->hasColumn('request_requirements', 'checked') && ! $schema->hasColumn('request_requirements', 'id')) {
            return;
        }

        if ($schema->hasColumn('request_requirements', 'checked')) {
            DB::connection('sibi')->table('request_requirements')->where('checked', false)->delete();
        }

        DB::connection('sibi')->statement('
            CREATE TABLE request_requirements_new (
                requirement_id bigint NOT NULL,
                request_number varchar(20) NOT NULL,
                user_id bigint,
                PRIMARY KEY (requirement_id, request_number),
                CONSTRAINT request_requirements_request_number_foreign
                    FOREIGN KEY (request_number) REFERENCES requests(request_number) ON DELETE CASCADE,
                CONSTRAINT request_requirements_requirement_id_foreign
                    FOREIGN KEY (requirement_id) REFERENCES requirements(id) ON DELETE CASCADE
            )
        ');

        DB::connection('sibi')->statement('
            INSERT INTO request_requirements_new (requirement_id, request_number, user_id)
            SELECT requirement_id, request_number, user_id
            FROM request_requirements
        ');

        $schema->drop('request_requirements');
        DB::connection('sibi')->statement('ALTER TABLE request_requirements_new RENAME TO request_requirements');
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('request_requirements');
    }
};
