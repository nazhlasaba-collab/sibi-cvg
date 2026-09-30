<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSolicitudRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tipo_regul'       => 'nullable|string|max:25',
            'forma_adjudica'   => 'nullable|string|max:25',
            'fecha'            => 'nullable|date',
            'observacion_soli' => 'nullable|string',
            'tipo_solicitud'   => 'sometimes|string|size:1',
            'id_ctu'           => 'nullable|integer|exists:ctu,id_ctu',
        ];
    }
}