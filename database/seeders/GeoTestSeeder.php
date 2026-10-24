<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GeoTestSeeder extends Seeder
{
    public function run(): void
    {
        // Los CTU siguen en sibi. Estados, municipios, parroquias y sectores están en ambiente.

        // --- CTUs de prueba ---
        DB::connection('sibi')->table('ctus')->insertOrIgnore([
            ['id' => 1, 'name' => 'CTU Prueba 1', 'registration_order' => 0],
            ['id' => 2, 'name' => 'CTU Prueba 2', 'registration_order' => 0],
            ['id' => 3, 'name' => 'CTU Prueba 3', 'registration_order' => 0],
        ]);

        // parish_id debe existir en ambiente.parishes
        DB::connection('ambiente')->table('sectors')->insertOrIgnore([
            ['code' => '001', 'name' => 'UD Prueba 1', 'parish_id' => 1, 'status' => 'active'],
            ['code' => '002', 'name' => 'UD Prueba 2', 'parish_id' => 1, 'status' => 'active'],
            ['code' => '003', 'name' => 'UD Prueba 3', 'parish_id' => 1, 'status' => 'active'],
        ]);

        DB::connection('sibi')->table('ctu_sectors')->insertOrIgnore([
            ['sector_id' => 1, 'ctu_id' => 1],
            ['sector_id' => 2, 'ctu_id' => 1],
            ['sector_id' => 2, 'ctu_id' => 2],
            ['sector_id' => 3, 'ctu_id' => 3],
        ]);
    }
}