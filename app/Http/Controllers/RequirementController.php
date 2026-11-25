<?php

namespace App\Http\Controllers;

use App\Models\Requirement;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Validator;

class RequirementController extends ApiController
{
    /**
     * GET /api/v1/requirements/manage
     * Listado de administración. person_type=N incluye Natural y Todos; J incluye Jurídico y Todos.
     */
    public function index(HttpRequest $http)
    {
        $query = Requirement::query()->orderBy('id');

        $type = strtoupper((string) $http->input('person_type', ''));
        if (in_array($type, ['N', 'J'], true)) {
            $query->whereIn('applicant_type', [$type, 'T']);
        } elseif ($type === 'T') {
            $query->where('applicant_type', 'T');
        }

        if ($http->boolean('only_active')) {
            $query->active();
        }

        $data = $query->get()->map(fn (Requirement $requirement) => $this->payload($requirement));

        return $this->returnOne('Requisitos obtenidos.', 200, $data);
    }

    public function show(int $id)
    {
        $requirement = Requirement::find($id);
        if (! $requirement) {
            return $this->returnOne('Requisito no encontrado.', 404, null);
        }

        return $this->returnOne('Requisito obtenido.', 200, $this->payload($requirement));
    }

    public function store(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), $this->rules());

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $data['is_active'] = $data['is_active'] ?? true;

        $requirement = Requirement::create($data);

        return $this->returnOne('Requisito registrado correctamente.', 201, $this->payload($requirement));
    }

    public function update(HttpRequest $http, int $id)
    {
        $requirement = Requirement::find($id);
        if (! $requirement) {
            return $this->returnOne('Requisito no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), $this->rules(partial: true));

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $requirement->update($data);

        return $this->returnOne('Requisito actualizado correctamente.', 200, $this->payload($requirement->fresh()));
    }

    public function updateStatus(HttpRequest $http, int $id)
    {
        $requirement = Requirement::find($id);
        if (! $requirement) {
            return $this->returnOne('Requisito no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $requirement->update([
            'is_active' => $http->boolean('is_active'),
        ]);

        return $this->returnOne('Estado actualizado.', 200, $this->payload($requirement->fresh()));
    }

    protected function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'description' => [$required, 'string'],
            'person_type' => [$required, 'in:N,J,T'],
            'is_required' => [$required, 'in:S,N'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }

    protected function payload(Requirement $requirement): array
    {
        $type = $requirement->person_type;

        return [
            'id'                => $requirement->id,
            'description'       => $requirement->description,
            'applicant_type'    => $type,
            'person_type'       => $type,
            'person_type_label' => match ($type) {
                'N' => 'Natural',
                'J' => 'Jurídico',
                'T' => 'Todos',
                default => null,
            },
            'is_required'       => $requirement->is_required,
            'is_active'         => (bool) $requirement->is_active,
        ];
    }
}
