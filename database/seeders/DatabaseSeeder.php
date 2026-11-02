<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            ApplicationTypeSeeder::class,
            RegularizationTypeSeeder::class,
            AdjudicationSeeder::class,
            StatusSeeder::class,
            CtuSeeder::class,
            CtuSectorSeeder::class,
            ExpedienteSeeder::class,
            OperationalStaffSeeder::class,
            DocumentFormatSeeder::class,
            AuthoritySeeder::class,
            // UserSeeder::class,
            // RoleSeeder::class,
            // RoleUserSeeder::class,
            // CompanySeeder::class,
        ]);
    }
}
