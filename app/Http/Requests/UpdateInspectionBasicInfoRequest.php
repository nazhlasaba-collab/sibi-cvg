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
            'cadastral_code.state_code'         => 'nullable|string|max:2',
            'cadastral_code.municipality_code'  => 'nullable|string|max:2',
            'cadastral_code.parish_code'        => 'nullable|string|max:2',
            'cadastral_code.sector_code'        => 'nullable|string|max:4',
            'cadastral_code.amb'                => 'nullable|string|max:3',
            'cadastral_code.manz'               => 'required|string|max:4',
            'cadastral_code.par'                => 'required|string|max:4',
            'cadastral_code.sbp'                => 'nullable|string|max:3',
            'cadastral_code.niv'                => 'nullable|string|max:3',
            'cadastral_code.und'                => 'nullable|string|max:3',
            'cadastral_code.sector_id'          => 'required|integer|exists:ambiente.sectors,id',
            'cadastral_code.neighborhood_id'    => 'nullable|integer|exists:sibi.neighborhoods,id',
            'decision'                          => 'nullable|in:delete,observe',
        ];
    }
}