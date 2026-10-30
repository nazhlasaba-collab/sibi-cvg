<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CtuSeeder extends Seeder
{
    public function run(): void
    {
        $ctus = [
            [
                'id'                  => 1,
                'partner_code'        => 'CTU-001',
                'name'                => 'CTU Barrio Unión',
                'representative_name' => 'María González',
                'representative_id_prefix' => 'V',
                'representative_id'   => '12345678',
                'position'            => 'Presidenta',
                'phone'               => '0414-1112233',
                'purchase_area'         => 1500.50,
                'reserve_amount'        => 25000.00,
                'initial_payment'       => 5000.00,
                'discount'              => 0,
                'installment_count'     => 12,
                'registration_number'   => 'REG-001',
                'protocol'              => 'Protocolo 2024-001',
                'office'                => 'Registro Principal',
                'year'                  => '2024',
                'registration_date'     => '2024-03-15',
                'registration_order'    => 1,
                'quarter'               => 'Q1',
            ],
            [
                'id'                  => 2,
                'partner_code'        => 'CTU-002',
                'name'                => 'CTU Los Samanes',
                'representative_name' => 'José Pérez',
                'representative_id_prefix' => 'V',
                'representative_id'   => '87654321',
                'position'            => 'Secretario',
                'phone'               => '0424-2223344',
                'purchase_area'         => 980.25,
                'reserve_amount'        => 18000.00,
                'initial_payment'       => 3500.00,
                'discount'              => 500.00,
                'installment_count'     => 10,
                'registration_number'   => 'REG-002',
                'protocol'              => 'Protocolo 2024-002',
                'office'                => 'Registro Auxiliar',
                'year'                  => '2024',
                'registration_date'     => '2024-06-20',
                'registration_order'    => 2,
                'quarter'               => 'Q2',
            ],
            [
                'id'                  => 3,
                'partner_code'        => 'CTU-003',
                'name'                => 'CTU El Progreso',
                'representative_name' => 'Ana Rodríguez',
                'representative_id_prefix' => 'V',
                'representative_id'   => '11223344',
                'position'            => 'Vocal',
                'phone'               => '0412-3334455',
                'purchase_area'         => 2100.00,
                'reserve_amount'        => 32000.00,
                'initial_payment'       => 8000.00,
                'discount'              => 0,
                'installment_count'     => 18,
                'registration_number'   => 'REG-003',
                'protocol'              => 'Protocolo 2025-001',
                'office'                => 'Registro Principal',
                'year'                  => '2025',
                'registration_date'     => '2025-01-10',
                'registration_order'    => 3,
                'quarter'               => 'Q1',
            ],
        ];

        foreach ($ctus as $ctu) {
            DB::connection('sibi')->table('ctus')->updateOrInsert(
                ['id' => $ctu['id']],
                $ctu
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('ctus', 'id'), (SELECT COALESCE(MAX(id), 1) FROM ctus))"
        );

        $this->command?->info('✅ ' . count($ctus) . ' CTU cargados en sibi.ctus.');
    }
}
