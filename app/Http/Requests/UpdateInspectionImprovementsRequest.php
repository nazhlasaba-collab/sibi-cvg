<?php

namespace App\Http\Requests;

use App\Models\Improvement;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInspectionImprovementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('improvements', []);

        foreach ($rows as $index => $row) {
            if (! is_array($row) || ! array_key_exists('occupant_occupation', $row)) {
                continue;
            }

            $rows[$index]['occupant_occupation'] = Improvement::occupationCode($row['occupant_occupation']);
        }

        $this->merge(['improvements' => $rows]);
    }

    public function rules(): array
    {
        return [
            'improvements'                         => 'required|array|min:1',
            'improvements.*.id'                    => 'nullable|integer|exists:sibi.improvements,id',
            'improvements.*.description'           => 'nullable|string',
            'improvements.*.occupant_occupation'   => 'required|in:PR,NP,AR,AC,OT',
            'improvements.*.applicant_id'          => 'nullable|integer|exists:sibi.applicants,applicant_id',
            'improvements.*.applicant'             => 'nullable|array',
            'improvements.*.applicant.person_type' => 'nullable|in:N,J',
            'improvements.*.applicant.cedula_prefix' => 'nullable|string|max:1',
            'improvements.*.applicant.cedula'      => 'nullable|string|max:9',
            'improvements.*.applicant.first_name'  => 'nullable|string|max:50',
            'improvements.*.applicant.last_name'   => 'nullable|string|max:50',
            'improvements.*.applicant.nationality' => 'nullable|string|max:20',
            'improvements.*.applicant.marital_status' => 'nullable|string|max:20',
            'improvements.*.applicant.occupation'  => 'nullable|string|max:50',
            'improvements.*.applicant.phone'       => 'nullable|string|max:30',
            'improvements.*.applicant.gender'      => 'nullable|in:M,F,O',
            'improvements.*.applicant.birth_date'  => 'nullable|date',
            'improvements.*.applicant.address'     => 'nullable|string|max:250',
            'improvements.*.applicant.alternate_address' => 'nullable|string|max:250',
            'improvements.*.owner_address'         => 'nullable|string|max:50',
            'improvements.*.registry_number'       => 'nullable|integer|min:0|max:32767',
            'improvements.*.registry_date'         => 'nullable|date',
            'improvements.*.volume'                => 'nullable|string|max:20',
            'improvements.*.circuit'               => 'nullable|string|max:30',
        ];
    }
};
