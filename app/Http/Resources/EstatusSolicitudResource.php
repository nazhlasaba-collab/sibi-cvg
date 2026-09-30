<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EstatusSolicitudResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id_estatus'  => $this->id_estatus,
            'nombre'      => $this->estatus->nombre_estatus ?? null,
            'fecha'       => optional($this->fecha)->format('Y-m-d'),
            'observacion' => $this->observacion,
        ];
    }
}