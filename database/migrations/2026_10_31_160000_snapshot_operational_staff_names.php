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

        if (! $schema->hasColumn('technicians', 'user_id')) {
            $schema->table('technicians', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable();
                $table->index('user_id');
            });
        }

        if (! $schema->hasColumn('coordinators', 'user_id')) {
            $schema->table('coordinators', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable();
                $table->index('user_id');
            });
        }

        $schema->table('operational_data', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('operational_data', 'technician_name')) {
                $table->string('technician_name', 150)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('operational_data', 'coordinator_name')) {
                $table->string('coordinator_name', 150)->nullable();
            }
        });

        DB::connection('sibi')->statement('
            ALTER TABLE operational_data
            DROP CONSTRAINT IF EXISTS operational_data_technician_id_foreign
        ');
        DB::connection('sibi')->statement('
            ALTER TABLE operational_data
            DROP CONSTRAINT IF EXISTS operational_data_coordinator_id_foreign
        ');

        $schema->table('operational_data', function (Blueprint $table) {
            $table->foreign('technician_id')
                ->references('id')->on('technicians')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->foreign('coordinator_id')
                ->references('id')->on('coordinators')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });

        DB::connection('sibi')->statement('
            UPDATE operational_data AS data
            SET technician_name = technicians.name
            FROM technicians
            WHERE data.technician_id = technicians.id
              AND data.technician_name IS NULL
        ');

        DB::connection('sibi')->statement('
            UPDATE operational_data AS data
            SET coordinator_name = coordinators.name
            FROM coordinators
            WHERE data.coordinator_id = coordinators.id
              AND data.coordinator_name IS NULL
        ');
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('operational_data', function (Blueprint $table) {
            $table->dropColumn(['technician_name', 'coordinator_name']);
        });

        Schema::connection('sibi')->table('technicians', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::connection('sibi')->table('coordinators', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
