<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionOperationalDataRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'technician_id'      => 'nullable|integer|exists:sibi.technicians,id',
            'coordinator_id'     => 'nullable|integer|exists:sibi.coordinators,id',
            'committee_number'   => 'nullable|string|max:20',
            'reviewed_by'        => 'nullable|string|max:100',
            'occupant_full_name' => 'nullable|string|max:150',
            'occupant_id_number' => 'nullable|string|max:15',
        ];
    }
}