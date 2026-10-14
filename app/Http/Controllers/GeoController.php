<?php

namespace App\Http\Controllers;

use App\Models\State;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\SectorUd;
use App\Models\Neighborhood;

class GeoController extends ApiController
{
    public function states()
    {
        $data = State::where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name']);

        return $this->returnOne('Estados obtenidos.', 200, $data);
    }

    public function municipalities(int $state)
    {
        $data = Municipality::where('state_id', $state)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name']);

        return $this->returnOne('Municipios obtenidos.', 200, $data);
    }

    public function parishes(int $municipality)
    {
        $data = Parish::where('municipality_id', $municipality)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name']);

        return $this->returnOne('Parroquias obtenidas.', 200, $data);
    }

    public function sectors(int $parish)
    {
        $data = SectorUd::where('parish_id', $parish)
            ->orderBy('name', self::ASC)
            ->get(['id', 'code', 'name']);

        return $this->returnOne('Sectores obtenidos.', 200, $data);
    }

    public function ctusBySector(int $sector)
    {
        $sectorModel = SectorUd::with(['ctus' => function ($query) {
            $query->orderBy('name', self::ASC);
        }])->find($sector);

        if (! $sectorModel) {
            return $this->returnOne('Sector no encontrado.', 404, null);
        }

        return $this->returnOne('CTU del sector obtenidos.', 200, $sectorModel->ctus);
    }

    public function neighborhoods()
    {
        $data = Neighborhood::orderBy('name', self::ASC)
            ->get(['id', 'code', 'name']);

        return $this->returnOne('Barrios obtenidos.', 200, $data);
    }
}