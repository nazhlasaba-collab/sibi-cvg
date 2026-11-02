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

        if (! $schema->hasTable('documentations')) {
            $schema->create('documentations', function (Blueprint $table) {
                $table->id();
                $table->string('application_id', 20);
                $table->unsignedBigInteger('format_id');
                $table->text('document');
                $table->string('reviewed_by')->nullable();
                $table->string('sent_to_notary')->nullable();
                $table->date('review_date')->nullable();
                $table->date('sent_to_notary_date')->nullable();
                $table->date('revision_date')->nullable();
                $table->string('observations', 100)->nullable();
                $table->unsignedInteger('created_by_user_id')->nullable();
                $table->date('generation_date')->nullable();
                $table->string('generation_time', 10)->nullable();
                $table->unsignedInteger('reviewed_by_user_id')->nullable();
                $table->unsignedInteger('notarized_by_user_id')->nullable();
                $table->char('is_notarized', 1)->nullable();
                $table->string('pdf_path')->nullable();
                $table->index('application_id');
            });
        } else {
            $applicationId = DB::connection('sibi')->selectOne("
                SELECT data_type
                FROM information_schema.columns
                WHERE table_schema = 'public'
                  AND table_name = 'documentations'
                  AND column_name = 'application_id'
            ");

            if ($applicationId && $applicationId->data_type !== 'character varying') {
                DB::connection('sibi')->statement(
                    'ALTER TABLE documentations ALTER COLUMN application_id TYPE varchar(20) USING application_id::text'
                );
            }

            $formatId = DB::connection('sibi')->selectOne("
                SELECT data_type
                FROM information_schema.columns
                WHERE table_schema = 'public'
                  AND table_name = 'documentations'
                  AND column_name = 'format_id'
            ");

            if ($formatId && ! in_array($formatId->data_type, ['bigint', 'integer'], true)) {
                DB::connection('sibi')->statement(
                    'ALTER TABLE documentations ALTER COLUMN format_id TYPE bigint USING format_id::bigint'
                );
            }

            if (! $schema->hasColumn('documentations', 'pdf_path')) {
                $schema->table('documentations', function (Blueprint $table) {
                    $table->string('pdf_path')->nullable();
                });
            }
        }

        if (! $schema->hasTable('authorities')) {
            $schema->create('authorities', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('id_number', 30);
                $table->char('gender', 1);
                $table->string('authority_type', 20);
                $table->text('resolution')->nullable();
                $table->string('rif', 20)->nullable();
                $table->char('active', 1)->default('S');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('sibi')->dropIfExists('authorities');
    }
};
