<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeoTestSeeder extends Seeder
{
    public function run(): void
    {
        // ⚠️ Estos datos van a 'sibi'. Los de 'ambiente' (parroquias) los asumo ya existentes.
        // Ajusta los IDs a los que existan en tu ambiente.

        // --- CTUs de prueba ---
        DB::connection('sibi')->table('ctus')->insertOrIgnore([
            ['id' => 1, 'name' => 'CTU Prueba 1', 'registration_order' => 0],
            ['id' => 2, 'name' => 'CTU Prueba 2', 'registration_order' => 0],
            ['id' => 3, 'name' => 'CTU Prueba 3', 'registration_order' => 0],
        ]);

        // --- sector_uds de prueba ---
        // ⚠️ idparroquia DEBE existir en 'ambiente.parishes'
        //    Cambia 1 por un id real de tu BD 'ambiente'
        DB::connection('sibi')->table('sector_uds')->insertOrIgnore([
            ['id_sector_ud' => 1, 'cod_sector_uds' => '001', 'nombre_sector_uds' => 'UD Prueba 1', 'idparroquia' => 1],
            ['id_sector_ud' => 2, 'cod_sector_uds' => '002', 'nombre_sector_uds' => 'UD Prueba 2', 'idparroquia' => 1],
            ['id_sector_ud' => 3, 'cod_sector_uds' => '003', 'nombre_sector_uds' => 'UD Prueba 3', 'idparroquia' => 1],
        ]);

        // --- Vínculos en uds_ctu ---
        DB::connection('sibi')->table('uds_ctu')->insertOrIgnore([
            ['id_ud' => 1, 'id_ctu' => 1],   // UD 1 → 1 CTU (autocompleta)
            ['id_ud' => 2, 'id_ctu' => 1],   // UD 2 → 2 CTUs (requiere enviar ctu_id)
            ['id_ud' => 2, 'id_ctu' => 2],
            ['id_ud' => 3, 'id_ctu' => 3],   // UD 3 → 1 CTU (autocompleta)
        ]);
    }
}