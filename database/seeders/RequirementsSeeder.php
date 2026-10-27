<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class RequirementsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ExpedienteSeeder::class);
    }
}
