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

        if (! $schema->hasTable('authorities')) {
            return;
        }

        if (! $schema->hasColumn('authorities', 'title')) {
            $schema->table('authorities', function (Blueprint $table) {
                $table->string('title', 30)->nullable()->after('name');
            });
        }

        $rows = DB::connection('sibi')->table('authorities')->select('id', 'name', 'title')->get();

        foreach ($rows as $row) {
            if (filled($row->title) || ! filled($row->name)) {
                continue;
            }

            if (! preg_match('/^(ABOG|ABG|ING|ECON|LCDA|LCDO|LIC|DR|DRA|ARQ|TSU)\.?\s+(.+)$/iu', trim($row->name), $matches)) {
                continue;
            }

            DB::connection('sibi')->table('authorities')->where('id', $row->id)->update([
                'title' => rtrim(mb_strtoupper($matches[1]), '.') . '.',
                'name'  => trim($matches[2]),
            ]);
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('sibi');

        if (! $schema->hasTable('authorities') || ! $schema->hasColumn('authorities', 'title')) {
            return;
        }

        $rows = DB::connection('sibi')->table('authorities')
            ->whereNotNull('title')
            ->where('title', '!=', '')
            ->get(['id', 'name', 'title']);

        foreach ($rows as $row) {
            $title = rtrim(trim((string) $row->title), '.');
            $name = trim((string) $row->name);

            DB::connection('sibi')->table('authorities')->where('id', $row->id)->update([
                'name' => trim($title . '. ' . $name),
            ]);
        }

        $schema->table('authorities', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
