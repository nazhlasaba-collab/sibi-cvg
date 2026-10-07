<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RequirementsSeeder extends Seeder
{
    public function run(): void
    {
        $requirements = [
            ['id' => 1,  'person_type' => 'T', 'is_required' => 'N', 'description' => 'Original y copia de la planilla de solicitud'],
            ['id' => 2,  'person_type' => 'N', 'is_required' => 'S', 'description' => 'Copia legible de la Cedula de Identidad (*)'],
            ['id' => 3,  'person_type' => 'N', 'is_required' => 'N', 'description' => 'De ser extranjero, una copia de la cedula de identidad que indique su condicion de residente y copia del pasaporte; en caso de nacionalizado presentar copia de la gaceta oficial respectiva y copia de la cedula de identidad venezolana'],
            ['id' => 4,  'person_type' => 'N', 'is_required' => 'S', 'description' => 'Constancia de residencia emanada de la Alcaldia, Asociacion de Vecinos y/o Consejo Comunal correspondiente (*)'],
            ['id' => 5,  'person_type' => 'T', 'is_required' => 'N', 'description' => 'Dibujo de como llegar al inmueble (croquis de ubicacion)'],
            ['id' => 6,  'person_type' => 'T', 'is_required' => 'N', 'description' => 'Titulo supletorio de Bienhechurias'],
            ['id' => 7,  'person_type' => 'T', 'is_required' => 'N', 'description' => 'Documento de compra-venta de bienhechurias'],
            ['id' => 8,  'person_type' => 'N', 'is_required' => 'N', 'description' => 'Factura de servicios (electricidad, agua, telefono, solvencia de pago derecho a frente)'],
            ['id' => 9,  'person_type' => 'N', 'is_required' => 'N', 'description' => 'Solvencia de pago a INAVI, FUNVICA (Si la vivienda fue construida por uno de estos organismos)'],
            ['id' => 10, 'person_type' => 'J', 'is_required' => 'S', 'description' => 'Registro de comercio (*)'],
            ['id' => 11, 'person_type' => 'J', 'is_required' => 'S', 'description' => 'Acta Constitutiva (*)'],
            ['id' => 12, 'person_type' => 'J', 'is_required' => 'S', 'description' => 'Fotocopia de la cedula de identidad del representante legal del comercio, industria o cooperativa (*)'],
        ];

        foreach ($requirements as $req) {
            DB::connection('sibi')->table('requirements')->updateOrInsert(
                ['id' => $req['id']],
                [
                    'description' => $req['description'],
                    'person_type' => $req['person_type'],
                    'is_required' => $req['is_required'],
                ]
            );
        }

        // Ajustar la secuencia
        DB::connection('sibi')->statement(
            "SELECT setval('requirements_id_seq', (SELECT MAX(id) FROM requirements))"
        );

        $this->command->info('✅ ' . count($requirements) . ' requisitos cargados.');
    }
}