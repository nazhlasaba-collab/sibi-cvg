<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApplicationStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            1  => 'Solicitud Recibida',
            2  => 'Solicitud Aprobada',
            3  => 'Proceso de Inspección',
            4  => 'Inspección Culminada',
            5  => 'Doc. Adjudicación Generado',
            6  => 'Doc. Adjudicación Visado',
            7  => 'Doc. Adjudicación en registro',
            8  => 'Doc. Adjudicación Protocolizado',
            9  => 'Doc. Aclaratorio Generado',
            10 => 'Doc. Aclaratorio Visado',
            11 => 'Doc. Aclaratorio en registro',
            12 => 'Doc. Aclaratorio Protocolizado',
            13 => 'Solicitud Inactiva',
            14 => 'Solicitud en observación',
        ];

        
        foreach ($statuses as $id => $name) {
            DB::connection('sibi')->table('statuses')->updateOrInsert(
                ['id' => $id],
                ['name' => $name]
            );
        }
    }
}