<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sibi';

    public function up(): void
    {
        Schema::connection('sibi')->table('benefactions', function (Blueprint $table) {
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'occupation_type')) {
                $table->string('occupation_type', 20)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'owner_first_name')) {
                $table->string('owner_first_name', 100)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'owner_last_name')) {
                $table->string('owner_last_name', 100)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'owner_id_type')) {
                $table->char('owner_id_type', 1)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'owner_id_number')) {
                $table->string('owner_id_number', 10)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'registry_number')) {
                $table->string('registry_number', 50)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'registry_date')) {
                $table->date('registry_date')->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'registry_volume')) {
                $table->string('registry_volume', 50)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'registry_circuit')) {
                $table->string('registry_circuit', 50)->nullable();
            }
            if (! Schema::connection('sibi')->hasColumn('benefactions', 'benefaction_description')) {
                $table->text('benefaction_description')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::connection('sibi')->table('benefactions', function (Blueprint $table) {
            $table->dropColumn([
                'occupation_type',
                'owner_first_name', 'owner_last_name',
                'owner_id_type', 'owner_id_number',
                'registry_number', 'registry_date',
                'registry_volume', 'registry_circuit',
                'benefaction_description',
            ]);
        });
    }
};