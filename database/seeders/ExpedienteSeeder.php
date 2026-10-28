<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpedienteSeeder extends Seeder
{
    //File requirements
    public function run(): void
    {
        $typeColumn = Schema::connection('sibi')->hasColumn('requirements', 'applicant_type')
            ? 'applicant_type'
            : 'person_type';

        $requirements = [
            ['id' => 1,  'type' => 'T', 'is_required' => 'N', 'description' => 'Original y copia de la planilla de solicitud'],
            ['id' => 2,  'type' => 'N', 'is_required' => 'S', 'description' => 'Copia legible de la Cedula de Identidad   (*)'],
            ['id' => 3,  'type' => 'N', 'is_required' => 'N', 'description' => 'De ser extranjero, una copia de la cedula de identidad que indique su condicion de residente y copia del pasaporte; en caso de nacionalizado presentar copia de la gaceta oficial respectiva y copia de la cedula de identidad venezolana'],
            ['id' => 4,  'type' => 'N', 'is_required' => 'S', 'description' => 'Constancia de residencia emanada de la Alcaldia, Asociacion de Vecinos y/o Consejo Comunal correspondiente  (*)'],
            ['id' => 5,  'type' => 'T', 'is_required' => 'N', 'description' => 'Dibujo de como llegar al inmueble (croquis de ubicacion)'],
            ['id' => 6,  'type' => 'T', 'is_required' => 'N', 'description' => 'Titulo supletorio de Bienhechurias'],
            ['id' => 7,  'type' => 'T', 'is_required' => 'N', 'description' => 'Documento de compra-venta de bienhechurias'],
            ['id' => 8,  'type' => 'N', 'is_required' => 'N', 'description' => 'Factura de servicios (electricidad, agua, telefono, solvencia de pago derecho a frente)'],
            ['id' => 9,  'type' => 'N', 'is_required' => 'N', 'description' => 'Solvencia de pago a INAVI, FUNVICA (Si la vivienda fue construida por uno de estos organismos)'],
            ['id' => 10, 'type' => 'J', 'is_required' => 'S', 'description' => 'Registro de comercio   (*)'],
            ['id' => 11, 'type' => 'J', 'is_required' => 'S', 'description' => 'Acta Constitutiva   (*)'],
            ['id' => 12, 'type' => 'J', 'is_required' => 'S', 'description' => 'Fotocopia de la cedula de identidad del representante legal del comercio, industria o cooperativa   (*)'],
        ];

        $hasActive = Schema::connection('sibi')->hasColumn('requirements', 'is_active');

        foreach ($requirements as $req) {
            $values = [
                'description' => $req['description'],
                $typeColumn   => $req['type'],
                'is_required' => $req['is_required'],
            ];

            if ($hasActive) {
                $values['is_active'] = true;
            }

            DB::connection('sibi')->table('requirements')->updateOrInsert(
                ['id' => $req['id']],
                $values
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('requirements', 'id'), (SELECT COALESCE(MAX(id), 1) FROM requirements))"
        );

        $this->command?->info('✅ ' . count($requirements) . ' requisitos de expediente cargados.');
    }
}
