<?php

namespace App\Http\Requests;

use App\Enums\CurrentUseEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInspectionLandDataRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('current_use') || $this->input('current_use') === null || $this->input('current_use') === '') {
            return;
        }

        $use = CurrentUseEnum::fromInput((string) $this->input('current_use'));
        if ($use) {
            $this->merge(['current_use' => $use->value]);
        }
    }

    public function rules(): array
    {
        return [
            'road_service'        => 'nullable|string|max:2',
            'electricity_service' => 'nullable|string|max:2',
            'water_service'       => 'nullable|string|max:2',
            'transport_service'   => 'nullable|string|max:2',
            'phone_service'       => 'nullable|string|max:2',
            'topography'          => 'nullable|string|max:2',
            'current_use'         => ['nullable', 'string', Rule::in(CurrentUseEnum::values())],
            'zoning'              => 'nullable|string|max:50',
            'unit_price'          => 'nullable|numeric|min:0',
            'land_area'           => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'current_use.in' => 'El uso actual debe ser Residencial, Comercial, Res/Com, Sin uso u Otro.',
        ];
    }
}