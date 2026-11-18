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

        if ($schema->hasTable('authorities')) {
            $schema->table('authorities', function (Blueprint $table) {
                if (! Schema::connection('sibi')->hasColumn('authorities', 'unit')) {
                    $table->text('unit')->nullable();
                }
                if (! Schema::connection('sibi')->hasColumn('authorities', 'signature_resolution')) {
                    $table->text('signature_resolution')->nullable();
                }
                if (! Schema::connection('sibi')->hasColumn('authorities', 'rif_prefix')) {
                    $table->char('rif_prefix', 1)->nullable();
                }
            });

            if (Schema::connection('sibi')->hasColumn('authorities', 'id_number')) {
                DB::connection('sibi')->statement(
                    'ALTER TABLE authorities ALTER COLUMN id_number TYPE varchar(120)'
                );
            }
            DB::connection('sibi')->statement(
                'ALTER TABLE authorities ALTER COLUMN authority_type TYPE varchar(120)'
            );
        }

        if (! $schema->hasTable('format_authorities')) {
            $schema->create('format_authorities', function (Blueprint $table) {
                $table->unsignedBigInteger('format_id');
                $table->unsignedBigInteger('authority_id');

                $table->primary(['format_id', 'authority_id']);

                $table->foreign('format_id')
                    ->references('format_id')->on('document_formats');
                $table->foreign('authority_id')
                    ->references('id')->on('authorities');
            });
        }

        if (! $schema->hasTable('legal_tradition')) {
            $schema->create('legal_tradition', function (Blueprint $table) {
                $table->id();
                $table->string('office', 100)->nullable();
                $table->date('registry_date')->nullable();
                $table->text('registry_number')->nullable();
                $table->string('folios', 30)->nullable();
                $table->string('protocol', 20)->nullable();
                $table->string('volume', 5)->nullable();
                $table->string('quarter', 10)->nullable();
                $table->string('year', 4)->nullable();
                $table->string('registrar', 50)->nullable();
                $table->string('position', 100)->nullable();
                $table->string('city', 50)->nullable();
                $table->string('address', 255)->nullable();
                $table->text('cancellation')->nullable();
            });
        }

        if (! $schema->hasTable('legal_tradition_sectors')) {
            $schema->create('legal_tradition_sectors', function (Blueprint $table) {
                $table->unsignedBigInteger('sector_id');
                $table->unsignedBigInteger('legal_tradition_id');

                $table->primary(['sector_id', 'legal_tradition_id']);

                $table->foreign('legal_tradition_id')
                    ->references('id')->on('legal_tradition');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        $schema->dropIfExists('legal_tradition_sectors');
        $schema->dropIfExists('legal_tradition');
        $schema->dropIfExists('format_authorities');

        if ($schema->hasTable('authorities')) {
            $schema->table('authorities', function (Blueprint $table) {
                foreach (['unit', 'signature_resolution', 'rif_prefix'] as $column) {
                    if (Schema::connection('sibi')->hasColumn('authorities', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
