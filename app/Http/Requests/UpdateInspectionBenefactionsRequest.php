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
            'benefactions.*.occupation_type'         => 'nullable|in:owner,non_owner,leased,caretaker,other',
            'benefactions.*.owner_first_name'        => 'nullable|string|max:100',
            'benefactions.*.owner_last_name'         => 'nullable|string|max:100',
            'benefactions.*.owner_id_type'           => 'nullable|in:V,E,J',
            'benefactions.*.owner_id_number'         => 'nullable|string|max:10',
            'benefactions.*.registry_number'         => 'nullable|string|max:50',
            'benefactions.*.registry_date'           => 'nullable|date',
            'benefactions.*.registry_volume'         => 'nullable|string|max:50',
            'benefactions.*.registry_circuit'        => 'nullable|string|max:50',
            'benefactions.*.owner_address'           => 'nullable|string|max:250',
            'benefactions.*.benefaction_description' => 'nullable|string|max:2000',
        ];
    }
}