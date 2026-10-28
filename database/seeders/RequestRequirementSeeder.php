<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** @deprecated Use ApplicationExpedientSeeder */
class RequestRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ApplicationExpedientSeeder::class);
    }
}
