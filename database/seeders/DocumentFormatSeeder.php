<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DocumentFormatSeeder extends Seeder
{
    /**
     * Plantillas de documento tomadas de la tabla formato de sibi-respaldo.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/document_formats.json');
        $formats = json_decode(file_get_contents($path), true);

        $sibi = DB::connection('sibi');

        foreach ($formats as $format) {
            $sibi->table('document_formats')->updateOrInsert(
                ['format_id' => $format['format_id']],
                $format
            );
        }

        $sibi->statement(
            "SELECT setval(pg_get_serial_sequence('document_formats', 'format_id'), (SELECT COALESCE(MAX(format_id), 1) FROM document_formats))"
        );

        $this->command?->info(count($formats) . ' formatos de documento cargados.');
    }
}
