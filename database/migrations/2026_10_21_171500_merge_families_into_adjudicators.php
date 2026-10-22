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
        $db = DB::connection('sibi');

        if (! $schema->hasTable('adjudicators')) {
            return;
        }

        if (! $schema->hasColumn('adjudicators', 'relationship_id')) {
            $schema->table('adjudicators', function (Blueprint $table) {
                $table->unsignedInteger('relationship_id')->nullable();
            });
        }

        if (! $schema->hasColumn('adjudicators', 'is_principal')) {
            $schema->table('adjudicators', function (Blueprint $table) {
                $table->boolean('is_principal')->default(false);
            });
        }

        if ($schema->hasTable('families') && $schema->hasColumn('adjudicators', 'request_number')) {
            $db->statement('
                UPDATE adjudicators AS a
                SET relationship_id = f.relationship_id
                FROM families AS f
                WHERE a.request_number = f.request_number
                  AND a.person_id = f.person_id
                  AND a.relationship_id IS NULL
            ');

            $db->statement('
                INSERT INTO adjudicators (request_number, person_id, relationship_id, is_principal)
                SELECT f.request_number, f.person_id, f.relationship_id, false
                FROM families AS f
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM adjudicators AS a
                    WHERE a.request_number = f.request_number
                      AND a.person_id = f.person_id
                )
            ');

            $db->statement('
                UPDATE adjudicators AS a
                SET is_principal = true
                FROM people AS p
                WHERE p.person_id = a.person_id
                  AND p.request_number = a.request_number
            ');
        }

        if ($schema->hasColumn('adjudicators', 'request_number')) {
            $db->statement('ALTER TABLE adjudicators RENAME COLUMN request_number TO application_id');
        }

        $db->statement('ALTER TABLE adjudicators DROP CONSTRAINT IF EXISTS adjudicators_request_number_foreign');

        $hasApplicationFk = $db->selectOne("
            SELECT 1 FROM pg_constraint WHERE conname = 'adjudicators_application_id_foreign'
        ");

        if (! $hasApplicationFk) {
            $db->statement('
                ALTER TABLE adjudicators
                ADD CONSTRAINT adjudicators_application_id_foreign
                FOREIGN KEY (application_id) REFERENCES application(id)
                ON UPDATE CASCADE ON DELETE CASCADE
            ');
        }

        $hasRelationshipFk = $db->selectOne("
            SELECT 1 FROM pg_constraint WHERE conname = 'adjudicators_relationship_id_foreign'
        ");

        if (! $hasRelationshipFk && $schema->hasTable('relationships')) {
            $db->statement('
                ALTER TABLE adjudicators
                ADD CONSTRAINT adjudicators_relationship_id_foreign
                FOREIGN KEY (relationship_id) REFERENCES relationships(id)
                ON UPDATE CASCADE ON DELETE SET NULL
            ');
        }

        $db->statement('ALTER INDEX IF EXISTS adjudicators_request_number_index RENAME TO adjudicators_application_id_index');
        $db->statement('ALTER INDEX IF EXISTS adjudicators_unique RENAME TO adjudicators_application_person_unique');

        $hasPrincipalIndex = $db->selectOne("
            SELECT 1 FROM pg_indexes
            WHERE schemaname = 'public' AND indexname = 'adjudicators_one_principal_unique'
        ");

        if (! $hasPrincipalIndex) {
            $db->statement('
                CREATE UNIQUE INDEX adjudicators_one_principal_unique
                ON adjudicators (application_id)
                WHERE is_principal
            ');
        }

        $schema->dropIfExists('families');
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        if (! $schema->hasTable('families') && $schema->hasTable('adjudicators')) {
            $schema->create('families', function (Blueprint $table) {
                $table->increments('id');
                $table->string('request_number', 20);
                $table->string('person_id', 12);
                $table->unsignedInteger('relationship_id')->nullable();

                $table->foreign('request_number')
                    ->references('id')->on('application')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                $table->foreign('person_id')
                    ->references('person_id')->on('people')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                $table->foreign('relationship_id')
                    ->references('id')->on('relationships')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });

            $db->statement('
                INSERT INTO families (request_number, person_id, relationship_id)
                SELECT application_id, person_id, relationship_id
                FROM adjudicators
                WHERE is_principal = false
            ');
        }

        $db->statement('DROP INDEX IF EXISTS adjudicators_one_principal_unique');
        $db->statement('ALTER TABLE adjudicators DROP CONSTRAINT IF EXISTS adjudicators_relationship_id_foreign');
        $db->statement('ALTER TABLE adjudicators DROP CONSTRAINT IF EXISTS adjudicators_application_id_foreign');

        if ($schema->hasColumn('adjudicators', 'application_id')) {
            $db->statement('ALTER TABLE adjudicators RENAME COLUMN application_id TO request_number');
            $db->statement('
                ALTER TABLE adjudicators
                ADD CONSTRAINT adjudicators_request_number_foreign
                FOREIGN KEY (request_number) REFERENCES application(id)
                ON UPDATE CASCADE ON DELETE CASCADE
            ');
        }

        $db->statement('ALTER INDEX IF EXISTS adjudicators_application_id_index RENAME TO adjudicators_request_number_index');
        $db->statement('ALTER INDEX IF EXISTS adjudicators_application_person_unique RENAME TO adjudicators_unique');

        if ($schema->hasColumn('adjudicators', 'relationship_id')) {
            $schema->table('adjudicators', function (Blueprint $table) {
                $table->dropColumn('relationship_id');
            });
        }

        if ($schema->hasColumn('adjudicators', 'is_principal')) {
            $schema->table('adjudicators', function (Blueprint $table) {
                $table->dropColumn('is_principal');
            });
        }
    }
};
