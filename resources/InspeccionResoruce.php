<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InspeccionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->idinspeccion,
            'num_solicitud'  => $this->num_solicitud,
            'fecha_inspec'   => optional($this->fecha_inspec)->format('Y-m-d'),
            'fecha_reginicio'=> optional($this->fecha_reginicio)->format('Y-m-d'),
            'fecha_regfin'   => optional($this->fecha_regfin)->format('Y-m-d'),
            'observaciones'  => $this->observaciones,
            'estatus_ins'    => $this->estatus_ins,
            'id_usuario'     => $this->id_usuario,
        ];
    }
}