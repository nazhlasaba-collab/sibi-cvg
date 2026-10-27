<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CtuSectorSeeder extends Seeder
{
    /**
     * Vincula CTU (sibi.ctus) con sectores UD (ambiente.sectors).
     * Los sector_id deben existir en ambiente; si no, se omiten con aviso.
     */
    public function run(): void
    {
        $links = [
            ['ctu_id' => 1, 'sector_id' => 1],
            ['ctu_id' => 1, 'sector_id' => 2],
            ['ctu_id' => 2, 'sector_id' => 2],
            ['ctu_id' => 3, 'sector_id' => 3],
        ];

        $now = now();
        $inserted = 0;
        $skipped = 0;

        foreach ($links as $link) {
            $ctuExists = DB::connection('sibi')->table('ctus')->where('id', $link['ctu_id'])->exists();
            if (! $ctuExists) {
                $this->command?->warn("CTU {$link['ctu_id']} no existe; omitiendo sector {$link['sector_id']}.");
                $skipped++;
                continue;
            }

            $sectorExists = DB::connection('ambiente')->table('sectors')->where('id', $link['sector_id'])->exists();
            if (! $sectorExists) {
                $this->command?->warn("Sector {$link['sector_id']} no existe en ambiente.sectors; omitiendo vínculo con CTU {$link['ctu_id']}.");
                $skipped++;
                continue;
            }

            DB::connection('sibi')->table('ctu_sectors')->updateOrInsert(
                [
                    'ctu_id'    => $link['ctu_id'],
                    'sector_id' => $link['sector_id'],
                ],
                [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $inserted++;
        }

        $this->command?->info("✅ {$inserted} vínculos ctu_sectors cargados ({$skipped} omitidos).");
    }
}
