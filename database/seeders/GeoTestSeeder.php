<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeoTestSeeder extends Seeder
{
    public function run(): void
    {
        // Estos datos van a 'sibi'. Las parroquias también viven en sibi.parishes.

        // --- CTUs de prueba ---
        DB::connection('sibi')->table('ctus')->insertOrIgnore([
            ['id' => 1, 'name' => 'CTU Prueba 1', 'registration_order' => 0],
            ['id' => 2, 'name' => 'CTU Prueba 2', 'registration_order' => 0],
            ['id' => 3, 'name' => 'CTU Prueba 3', 'registration_order' => 0],
        ]);

        // --- sector_uds de prueba ---
        // parish_id debe existir en sibi.parishes
        DB::connection('sibi')->table('sector_uds')->insertOrIgnore([
            ['id' => 1, 'code' => '001', 'name' => 'UD Prueba 1', 'parish_id' => 1],
            ['id' => 2, 'code' => '002', 'name' => 'UD Prueba 2', 'parish_id' => 1],
            ['id' => 3, 'code' => '003', 'name' => 'UD Prueba 3', 'parish_id' => 1],
        ]);

        DB::connection('sibi')->table('ctu_sectors')->insertOrIgnore([
            ['sector_id' => 1, 'ctu_id' => 1],
            ['sector_id' => 2, 'ctu_id' => 1],
            ['sector_id' => 2, 'ctu_id' => 2],
            ['sector_id' => 3, 'ctu_id' => 3],
        ]);
    }
}