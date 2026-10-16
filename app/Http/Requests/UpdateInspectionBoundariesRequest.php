<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionBoundariesRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'boundary_type' => 'nullable|in:F,NF',
            'north'         => 'nullable|string|max:250',
            'south'         => 'nullable|string|max:250',
            'east'          => 'nullable|string|max:250',
            'west'          => 'nullable|string|max:250',
            'sketch_path'   => 'nullable|string|max:255',
        ];
    }
}