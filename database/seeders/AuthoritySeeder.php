<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthoritySeeder extends Seeder
{
    /**
     * Presidente vigente que el formato de adjudicación sustituye al abrirse.
     */
    public function run(): void
    {
        DB::connection('sibi')->table('authorities')->updateOrInsert(
            ['id' => 1],
            [
                'name'           => 'Héctor José Silva Hernández',
                'id_number'      => 'V-15.844.126',
                'cedula_prefix'  => 'V',
                'cedula'         => '15844126',
                'gender'         => 'M',
                'authority_type' => 'PRESIDENTE',
                'resolution'     => 'Decreto Presidencial N° 5.035 de fecha 05 de noviembre de 2024, publicado en la Gaceta Oficial de la República Bolivariana de Venezuela N° 45.000, de fecha 05 de noviembre de 2024',
                'rif'            => 'V-156441257',
                'active'         => 'S',
            ]
        );

        DB::connection('sibi')->statement(
            "SELECT setval(pg_get_serial_sequence('authorities', 'id'), (SELECT COALESCE(MAX(id), 1) FROM authorities))"
        );
    }
}
