<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationalStaffSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $sibi = DB::connection('sibi');

        $sibi->table('technicians')->updateOrInsert(
            ['id' => 1],
            [
                'user_id'           => null,
                'name'              => 'Luisa Lezama',
                'agency'            => 'CVG',
                'status'            => 'active',
                'name_user_created' => 'seeder',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]
        );

        $sibi->table('coordinators')->updateOrInsert(
            ['id' => 1],
            [
                'user_id'           => null,
                'name'              => 'Zonia Brito',
                'status'            => 'active',
                'name_user_created' => 'seeder',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]
        );

        $sibi->statement("SELECT setval('technicians_id_seq', (SELECT MAX(id) FROM technicians))");
        $sibi->statement("SELECT setval('coordinators_id_seq', (SELECT MAX(id) FROM coordinators))");
    }
}
