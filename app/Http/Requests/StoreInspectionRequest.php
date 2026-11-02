<?php

namespace App\Http\Requests;

use App\Enums\InspectionStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInspectionRequest extends FormRequest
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
            'inspection_date' => 'required|date',
            'start_date'      => 'nullable|date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
            'observations'    => 'nullable|string|max:2000',
            'status'          => ['sometimes', Rule::in(InspectionStatusEnum::values())],
            'user_id'         => 'nullable|integer',
        ];
    }
}