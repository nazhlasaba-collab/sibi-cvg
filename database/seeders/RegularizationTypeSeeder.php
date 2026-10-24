<?php

namespace Database\Seeders;

use App\Models\RegularizationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegularizationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['id' => RegularizationType::COMERCIAL, 'name' => 'Comercial'],
            ['id' => RegularizationType::RESIDENCIAL, 'name' => 'Residencial'],
        ];

        foreach ($types as $type) {
            DB::connection('sibi')->table('regularization_types')->updateOrInsert(
                ['id' => $type['id']],
                ['name' => $type['name']]
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval('regularization_types_id_seq', (SELECT MAX(id) FROM regularization_types))"
        );

        $this->command?->info('✅ ' . count($types) . ' regularization types cargados.');
    }
}
