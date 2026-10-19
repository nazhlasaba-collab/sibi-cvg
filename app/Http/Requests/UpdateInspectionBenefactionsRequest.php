<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionBenefactionsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'benefactions'                           => 'required|array',
            'benefactions.*.id'                      => 'nullable|integer|exists:sibi.benefactions,id',

            // Ocupación del pisatario
            //  - owner      → se toma al solicitante de la solicitud (datos automáticos)
            //  - otros      → la persona se busca/crea en `people` y se vincula en `occupants`
            'benefactions.*.occupation_type'         => 'nullable|in:owner,non_owner,leased,caretaker,other',

            // Datos del ocupante (obligatorios cuando NO es propietario)
            'benefactions.*.owner_id_type'           => 'nullable|in:V,E,J|required_if:benefactions.*.occupation_type,non_owner,leased,caretaker,other',
            'benefactions.*.owner_id_number'         => 'nullable|string|max:9|required_if:benefactions.*.occupation_type,non_owner,leased,caretaker,other',
            'benefactions.*.owner_first_name'        => 'nullable|string|max:50',
            'benefactions.*.owner_last_name'         => 'nullable|string|max:50',

            // Datos adicionales opcionales para crear la persona en `people`
            'benefactions.*.person'                   => 'nullable|array',
            'benefactions.*.person.marital_status'    => 'nullable|string|max:20',
            'benefactions.*.person.nationality'       => 'nullable|string|max:20',
            'benefactions.*.person.occupation'        => 'nullable|string|max:50',
            'benefactions.*.person.phone'             => 'nullable|string|max:30',
            'benefactions.*.person.gender'            => 'nullable|in:M,F,O',
            'benefactions.*.person.birth_date'        => 'nullable|date',
            'benefactions.*.person.address'           => 'nullable|string|max:250',
            'benefactions.*.person.alternate_address' => 'nullable|string|max:250',

            // Documento
            'benefactions.*.registry_number'         => 'nullable|string|max:50',
            'benefactions.*.registry_date'           => 'nullable|date',
            'benefactions.*.registry_volume'         => 'nullable|string|max:50',
            'benefactions.*.registry_circuit'        => 'nullable|string|max:50',

            // Dirección y descripción
            'benefactions.*.owner_address'           => 'nullable|string|max:250',
            'benefactions.*.benefaction_description' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'benefactions.*.owner_id_type.required_if'   => 'Debe indicar el tipo de cédula del ocupante cuando no es propietario.',
            'benefactions.*.owner_id_number.required_if' => 'Debe indicar la cédula del ocupante cuando no es propietario.',
        ];
    }
}
