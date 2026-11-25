<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        $schema = Schema::connection('ambiente');

        if (! $schema->hasTable('users')) {
            return;
        }

        $schema->table('users', function (Blueprint $table) use ($schema) {
            if (! $schema->hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable();
            }
            if (! $schema->hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable();
            }
            if (! $schema->hasColumn('users', 'cedula_prefix')) {
                $table->string('cedula_prefix', 1)->nullable();
            }
            if (! $schema->hasColumn('users', 'cedula')) {
                $table->string('cedula', 20)->nullable();
            }
            if (! $schema->hasColumn('users', 'description')) {
                $table->text('description')->nullable();
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('ambiente');

        if (! $schema->hasTable('users')) {
            return;
        }

        $schema->table('users', function (Blueprint $table) use ($schema) {
            foreach (['first_name', 'last_name', 'cedula_prefix', 'cedula', 'description'] as $column) {
                if ($schema->hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
