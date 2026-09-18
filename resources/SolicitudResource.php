<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SolicitudResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->idsolicitud,
            'num_solicitud'   => $this->num_solicitud,
            'tipo_regul'      => $this->tipo_regul,
            'forma_adjudica'  => $this->forma_adjudica,
            'fecha'           => optional($this->fecha)->format('Y-m-d'),
            'observacion'     => $this->observacion_soli,
            'tipo_solicitud'  => $this->tipo_solicitud,
            'id_ctu'          => $this->id_ctu,
            'fecha_reginicio' => optional($this->fecha_reginicio)->format('Y-m-d'),
            'fecha_regfin'    => optional($this->fecha_regfin)->format('Y-m-d'),

            'ctu' => $this->whenLoaded('ctu', fn () => [
                'id'     => $this->ctu->id_ctu,
                'nombre' => $this->ctu->nombre,
                'codigo' => $this->ctu->cod_asocia,
            ]),

            'estatus' => $this->whenLoaded('estatusActual', function () {
                if (!$this->estatusActual) return null;
                return [
                    'id'          => $this->estatusActual->id_estatus,
                    'nombre'      => $this->estatusActual->estatus->nombre_estatus ?? null,
                    'fecha'       => optional($this->estatusActual->fecha)->format('Y-m-d'),
                    'observacion' => $this->estatusActual->observacion,
                ];
            }),

            'solicitante' => $this->whenLoaded('solicitante', function () {
                if (!$this->solicitante) return null;
                $s = $this->solicitante;
                $persona = $s->personaNatural ?? $s->personaJuridica;

                return [
                    'ci'         => $s->ci_solicitante,
                    'tipo'       => $s->personaJuridica ? 'J' : 'N',
                    'nombre'     => $persona->nombre ?? $persona->nombre_empresa ?? null,
                    'apellido'   => $persona->apellido ?? null,
                    'razon_social' => $persona->razon_social ?? null,
                    'telefono'   => $persona->telefono ?? null,
                    'direccion'  => $persona->direccion ?? $persona->direccion_fiscal ?? null,
                    'nacionalidad' => $persona->nacionalidad ?? null,
                ];
            }),

            'ubicacion' => $this->whenLoaded('ubicacion', function () {
                if (!$this->ubicacion) return null;
                $u = $this->ubicacion;
                $sector = $u->sectorUd;

                return [
                    'sector'       => $sector->nombre_sector_uds ?? $u->sector,
                    'manzana'      => $u->manz,
                    'parcela'      => $u->parcela,
                    'tipo_parcela' => $u->tipo_parcela,
                    'direccion'    => $u->desc_direccion,
                    'parroquia'    => $sector->parroquia->nombre_parroquia ?? null,
                    'municipio'    => $sector->parroquia->municipio->nombre_municipio ?? null,
                    'estado'       => $sector->parroquia->municipio->estado->nombre_estado ?? null,
                ];
            }),

            'requisitos' => RequisitoSolResource::collection($this->whenLoaded('requisitos')),
            'historial_estatus' => EstatusSolicitudResource::collection($this->whenLoaded('historialEstatus')),
            'inspecciones' => InspeccionResource::collection($this->whenLoaded('inspecciones')),
            'documentos'   => DocumentoResource::collection($this->whenLoaded('documentos')),
        ];
    }
}