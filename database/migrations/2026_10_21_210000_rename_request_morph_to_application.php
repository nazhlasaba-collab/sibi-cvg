<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'ambiente';

    public function up(): void
    {
        if (! Schema::connection('ambiente')->hasTable('attachments')) {
            return;
        }

        DB::connection('ambiente')->table('attachments')
            ->where('attachmentable_type', 'App\\Models\\Request')
            ->update(['attachmentable_type' => 'App\\Models\\Application']);
    }

    public function down(): void
    {
        if (! Schema::connection('ambiente')->hasTable('attachments')) {
            return;
        }

        DB::connection('ambiente')->table('attachments')
            ->where('attachmentable_type', 'App\\Models\\Application')
            ->update(['attachmentable_type' => 'App\\Models\\Request']);
    }
};
