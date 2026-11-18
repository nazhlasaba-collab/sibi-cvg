<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    /**
     * Catálogo de estatus de solicitud (tabla statuses).
     */
    public function run(): void
    {
        $statuses = [
            ['id' => 1,  'name' => 'Solicitud Recibida'],
            ['id' => 2,  'name' => 'Solicitud Aprobada'],
            ['id' => 3,  'name' => 'Proceso de Inspección'],
            ['id' => 4,  'name' => 'Inspección Culminada'],
            ['id' => 5,  'name' => 'Doc. Adjudicación Generado'],
            ['id' => 6,  'name' => 'Doc. Adjudicación Visado'],
            ['id' => 7,  'name' => 'Doc. Adjudicación en registro'],
            ['id' => 8,  'name' => 'Doc. Adjudicación Protocolizado'],
            ['id' => 9,  'name' => 'Doc. Aclaratorio Generado'],
            ['id' => 10, 'name' => 'Doc. Aclaratorio Visado'],
            ['id' => 11, 'name' => 'Doc. Aclaratorio en registro'],
            ['id' => 12, 'name' => 'Doc. Aclaratorio Protocolizado'],
            ['id' => 13, 'name' => 'Solicitud Inactiva'],
            ['id' => 14, 'name' => 'Solicitud en observación'],
        ];

        foreach ($statuses as $status) {
            DB::connection('sibi')->table('statuses')->updateOrInsert(
                ['id' => $status['id']],
                ['name' => $status['name']]
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('statuses', 'id'), (SELECT COALESCE(MAX(id), 1) FROM statuses))"
        );

        $this->command?->info('✅ ' . count($statuses) . ' estatus cargados.');
    }
}
