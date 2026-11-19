<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionBasicInfoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cadastral_code'                    => 'required|array',
            'cadastral_code.state_code'         => ['required', 'regex:/^\d{2}$/'],
            'cadastral_code.municipality_code'  => ['required', 'regex:/^\d{2}$/'],
            'cadastral_code.parish_code'        => ['required', 'regex:/^\d{2}$/'],
            'cadastral_code.sector_id'          => 'required|integer|exists:ambiente.sectors,id',
            'cadastral_code.amb'                => 'nullable|string|max:3',
            'cadastral_code.manz'               => 'required|string|max:4',
            'cadastral_code.par'                => 'required|string|max:4',
            'cadastral_code.sbp'                => 'nullable|string|max:3',
            'cadastral_code.niv'                => 'nullable|string|max:3',
            'cadastral_code.und'                => 'nullable|string|max:3',
            'cadastral_code.neighborhood_id'    => 'nullable|integer|exists:sibi.neighborhoods,id',
            'urban_zone'                        => 'required|string|max:50',
            'street'                            => 'required|string|max:35',
            'house_number'                      => 'required|string|max:15',
        ];
    }

    public function messages(): array
    {
        $format = 'El formato no es el correcto.';

        return [
            'cadastral_code.state_code.regex'        => $format,
            'cadastral_code.municipality_code.regex' => $format,
            'cadastral_code.parish_code.regex'       => $format,
        ];
    }
}