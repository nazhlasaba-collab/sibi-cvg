<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RequisitoSolResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id_requisito' => $this->id_requisitos,
            'descripcion'  => $this->requisito->requisitos ?? null,
            'indispensable'=> $this->requisito->indispensable ?? null,
            'entregado'    => true,
            'id_usuario'   => $this->id_usuario,
        ];
    }
}