<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSolicitudRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'num_solicitud'    => 'required|string|max:255',
            'tipo_regul'       => 'nullable|string|max:25',
            'forma_adjudica'   => 'nullable|string|max:25',
            'fecha'            => 'nullable|date',
            'observacion_soli' => 'nullable|string',
            'tipo_solicitud'   => 'required|string|size:1',
            'id_ctu'           => 'nullable|integer|exists:ctu,id_ctu',
            'fecha_reginicio'  => 'nullable|date',
            'id_usuario'       => 'nullable|integer|exists:seg_usuarios,id_usuario',

            // ❌ Eliminada:
            // 'solicitante.ci_solicitante' => 'required|string|max:12',

            'ubicacion.cod_sector'     => 'nullable|integer|exists:sector_uds,id_sector_ud',
            'ubicacion.manz'           => 'nullable|string|max:15',
            'ubicacion.parcela'        => 'nullable|string|max:8',
            'ubicacion.sector'         => 'nullable|string|max:25',
            'ubicacion.desc_direccion' => 'nullable|string',
            'ubicacion.tipo_parcela'   => 'nullable|string|max:50',

            'requisitos'   => 'nullable|array',
            'requisitos.*' => 'integer|exists:requisitos,id_requisitos',
        ];
    }
}