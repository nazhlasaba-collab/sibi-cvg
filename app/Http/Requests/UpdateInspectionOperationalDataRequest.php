<?php

namespace App\Http\Requests;

use App\Enums\InspectionStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInspectionOperationalDataRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if (! $this->has('status') || ! is_string($this->status)) {
            return;
        }

        $status = InspectionStatusEnum::fromInput($this->status);
        if ($status) {
            $this->merge(['status' => $status->value]);
        }
    }

    public function rules(): array
    {
        return [
            'technician_id'      => 'nullable|integer|exists:sibi.technicians,id',
            'coordinator_id'     => 'nullable|integer|exists:sibi.coordinators,id',
            'committee_number'   => 'nullable|string|max:20',
            'reviewed_by'        => 'nullable|string|max:100',
            'occupant_full_name' => 'nullable|string|max:150',
            'occupant_id_number' => 'nullable|string|max:15',
            'status'             => ['required', 'string', Rule::in(InspectionStatusEnum::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Debe indicar el estado de la inspección.',
            'status.in'       => 'El estado debe ser iniciada o culminada.',
        ];
    }
}