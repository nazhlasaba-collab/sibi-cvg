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

        if ($schema->hasColumn('applicants', 'tax_id') && ! $schema->hasColumn('applicants', 'cedula')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN tax_id TO cedula');
            $db->statement('ALTER INDEX IF EXISTS applicants_tax_id_index RENAME TO applicants_cedula_index');
        }

       
        if ($schema->hasColumn('applicants', 'tax_id_prefix') && ! $schema->hasColumn('applicants', 'cedula_prefix')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN tax_id_prefix TO cedula_prefix');
        }

        
        if (! $schema->hasColumn('applicants', 'rif')) {
            $schema->table('applicants', function (Blueprint $table) {
                $table->string('rif', 20)->nullable()->after('cedula_prefix');
            });
        }

       
        if (! $schema->hasColumn('applicants', 'rif_prefix')) {
            $schema->table('applicants', function (Blueprint $table) {
                $table->string('rif_prefix', 1)->nullable()->after('rif');
            });
        }

        
        if ($schema->hasTable('applicants') && $schema->hasColumn('applicants', 'applicant_id')) {
            
           
            $db->statement('CREATE SEQUENCE IF NOT EXISTS applicants_applicant_id_seq');
            
            
            $db->statement("ALTER TABLE applicants ALTER COLUMN applicant_id SET DEFAULT nextval('applicants_applicant_id_seq')");
            
           
            $db->statement("ALTER SEQUENCE applicants_applicant_id_seq OWNED BY applicants.applicant_id");
            
           
            $db->statement("SELECT setval('applicants_applicant_id_seq', COALESCE((SELECT MAX(applicant_id::bigint) FROM applicants), 1), (SELECT COUNT(*) > 0 FROM applicants))");
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');
        $db = DB::connection('sibi');

        
        if ($schema->hasTable('applicants') && $schema->hasColumn('applicants', 'applicant_id')) {
            $db->statement('ALTER TABLE applicants ALTER COLUMN applicant_id DROP DEFAULT');
            $db->statement('DROP SEQUENCE IF EXISTS applicants_applicant_id_seq');
        }

        
        if ($schema->hasColumn('applicants', 'rif')) {
            $schema->table('applicants', function (Blueprint $table) {
                $table->dropColumn('rif');
            });
        }

        if ($schema->hasColumn('applicants', 'rif_prefix')) {
            $schema->table('applicants', function (Blueprint $table) {
                $table->dropColumn('rif_prefix');
            });
        }

        
        if ($schema->hasColumn('applicants', 'cedula_prefix') && ! $schema->hasColumn('applicants', 'tax_id_prefix')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN cedula_prefix TO tax_id_prefix');
        }

    
        if ($schema->hasColumn('applicants', 'cedula') && ! $schema->hasColumn('applicants', 'tax_id')) {
            $db->statement('ALTER TABLE applicants RENAME COLUMN cedula TO tax_id');
            $db->statement('ALTER INDEX IF EXISTS applicants_cedula_index RENAME TO applicants_tax_id_index');
        }
    }
};
