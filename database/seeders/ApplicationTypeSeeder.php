<?php

namespace Database\Seeders;

use App\Models\ApplicationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApplicationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['id' => ApplicationType::URBAN, 'name' => 'Urbano'],
            ['id' => ApplicationType::RURAL, 'name' => 'Rural'],
        ];

        foreach ($types as $type) {
            DB::connection('sibi')->table('application_types')->updateOrInsert(
                ['id' => $type['id']],
                ['name' => $type['name']]
            );
        }

        DB::connection('sibi')->statement(
            "SELECT setval('application_types_id_seq', (SELECT MAX(id) FROM application_types))"
        );

        $this->command?->info('✅ ' . count($types) . ' application types cargados.');
    }
}
