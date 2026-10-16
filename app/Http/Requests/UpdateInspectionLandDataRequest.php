<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionLandDataRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'road_service'        => 'nullable|string|max:2',
            'electricity_service' => 'nullable|string|max:2',
            'water_service'       => 'nullable|string|max:2',
            'transport_service'   => 'nullable|string|max:2',
            'phone_service'       => 'nullable|string|max:2',
            'topography'          => 'nullable|string|max:2',
            'current_use'         => 'nullable|string|max:2',
            'zoning'              => 'nullable|string|max:50',
            'unit_price'          => 'nullable|numeric|min:0',
            'land_area'           => 'nullable|numeric|min:0',
            'total_price'         => 'nullable|numeric|min:0',
        ];
    }
}