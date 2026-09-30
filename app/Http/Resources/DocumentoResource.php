<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DocumentoResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id_documento,
            'num_solicitud'  => $this->num_solicitud,
            'id_formato'     => $this->id_formato,
            'fecha_visado'   => optional($this->fecha_visado)->format('Y-m-d'),
            'fecha_revision' => optional($this->fecha_revision)->format('Y-m-d'),
            'observaciones'  => $this->observaciones,
            'protocolizado'  => $this->protocolizado,
        ];
    }
}