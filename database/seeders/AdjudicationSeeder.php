<?php

namespace Database\Seeders;

use App\Models\Adjudication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdjudicationSeeder extends Seeder
{
    public function run(): void
    {
        $adjudications = [
            ['id' => Adjudication::VENTA_COMUN, 'name' => 'Venta Común'],
            ['id' => Adjudication::VENTA_A_CONTADO, 'name' => 'Venta a Contado'],
            ['id' => Adjudication::NO_APLICA, 'name' => 'No Aplica'],
        ];

        foreach ($adjudications as $adjudication) {
            DB::connection('sibi')->table('adjudications')->updateOrInsert(
                ['id' => $adjudication['id']],
                ['name' => $adjudication['name']]
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval('adjudications_id_seq', (SELECT MAX(id) FROM adjudications))"
        );

        $this->command?->info('✅ ' . count($adjudications) . ' adjudications cargados.');
    }
}
