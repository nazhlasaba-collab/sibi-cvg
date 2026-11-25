<?php

namespace App\Http\Controllers;

use App\Models\Authority;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AuthorityController extends ApiController
{
    private const UNITS = [
        'MIBAM',
        'BIENES INMUEBLES',
        'BIENES INMUEBLES (E)',
        'OFIC. CORPORATIVA DE ASUNTOS LEGALES',
        'OFIC. CORPORATIVA DE ASUNTOS LEGALES (E)',
        'MINPPIBES',
        'OTRO',
    ];

    /**
     * GET /api/v1/authorities
     * Filtro de las pestañas: ?authority_type=PRESIDENTE o GERENTE.
     */
    public function index(HttpRequest $http)
    {
        $query = Authority::query()->orderBy('id');

        $type = $this->authorityType($http->input('authority_type'));
        if ($type) {
            $query->where('authority_type', $type);
        }

        $active = $this->activeFlag($http->input('status', $http->input('active')));
        if ($active) {
            $query->where('active', $active);
        }

        $data = $query->get()->map(fn (Authority $authority) => $this->payload($authority));

        return $this->returnOne('Autoridades obtenidas.', 200, $data);
    }

    public function show(int $id)
    {
        $authority = Authority::find($id);
        if (! $authority) {
            return $this->returnOne('Autoridad no encontrada.', 404, null);
        }

        return $this->returnOne('Autoridad obtenida.', 200, $this->payload($authority));
    }

    public function store(HttpRequest $http)
    {
        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules());
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $data['active'] = $data['active'] ?? 'S';

        $authority = Authority::create($data);

        return $this->returnOne('Autoridad registrada correctamente.', 201, $this->payload($authority));
    }

    public function update(HttpRequest $http, int $id)
    {
        $authority = Authority::find($id);
        if (! $authority) {
            return $this->returnOne('Autoridad no encontrada.', 404, null);
        }

        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules(partial: true));
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $authority->update($data);

        return $this->returnOne('Autoridad actualizada correctamente.', 200, $this->payload($authority->fresh()));
    }

    public function updateStatus(HttpRequest $http, int $id)
    {
        $authority = Authority::find($id);
        if (! $authority) {
            return $this->returnOne('Autoridad no encontrada.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $authority->update([
            'active' => $http->boolean('is_active') ? 'S' : 'N',
        ]);

        return $this->returnOne('Estado actualizado.', 200, $this->payload($authority->fresh()));
    }

    protected function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'cedula_prefix'        => [$required, 'string', 'max:1', 'in:V,E'],
            'cedula'               => [$required, 'string', 'max:20'],
            'rif_prefix'           => ['nullable', 'string', 'max:1'],
            'rif'                  => ['nullable', 'string', 'max:20'],
            'name'                 => [$required, 'string', 'max:150'],
            'title'                => ['nullable', 'string', 'max:30'],
            'last_name'            => ['nullable', 'string', 'max:150'],
            'gender'               => [$required, 'in:M,F'],
            'authority_type'       => [$required, 'in:PRESIDENTE,GERENTE'],
            'resolution'           => ['nullable', 'string'],
            'signature_resolution' => ['nullable', 'string'],
            'unit'                 => ['nullable', Rule::in(self::UNITS)],
            'active'               => ['sometimes', 'in:S,N'],
        ];
    }

    protected function normalize(HttpRequest $http): void
    {
        if ($http->exists('gender')) {
            $gender = $this->gender($http->input('gender'));
            if ($gender) {
                $http->merge(['gender' => $gender]);
            }
        }

        if ($http->exists('authority_type')) {
            $type = $this->authorityType($http->input('authority_type'));
            if ($type) {
                $http->merge(['authority_type' => $type]);
            }
        }

        if ($http->exists('unit')) {
            $unit = $this->unit($http->input('unit'));
            if ($unit) {
                $http->merge(['unit' => $unit]);
            }
        }

        if ($http->exists('apellido') && ! $http->exists('last_name')) {
            $http->merge(['last_name' => $http->input('apellido')]);
        }

        if (! $http->filled('cedula') && $http->filled('id_number')) {
            [$prefix, $number] = $this->splitIdentity($http->input('id_number'));
            $http->merge([
                'cedula_prefix' => $http->input('cedula_prefix') ?: $prefix,
                'cedula' => $number,
            ]);
        }

        if ($http->filled('cedula_prefix')) {
            $http->merge(['cedula_prefix' => strtoupper(trim((string) $http->input('cedula_prefix')))]);
        }

        if ($http->filled('cedula')) {
            $digits = preg_replace('/\D/', '', (string) $http->input('cedula')) ?? '';
            $http->merge(['cedula' => $digits !== '' ? $digits : trim((string) $http->input('cedula'))]);
        }

        if ($http->exists('title') && is_string($http->input('title'))) {
            $title = trim($http->input('title'));
            $http->merge(['title' => $title !== '' ? $title : null]);
        }

        if ($http->exists('rif_prefix') && is_string($http->input('rif_prefix'))) {
            $http->merge(['rif_prefix' => strtoupper(trim($http->input('rif_prefix')))]);
        }

        $active = $this->activeFlag($http->input('status', $http->input('active')));
        if ($active && ($http->exists('status') || $http->exists('active'))) {
            $http->merge(['active' => $active]);
        }
    }

    protected function gender(mixed $value): ?string
    {
        $value = mb_strtoupper(trim((string) $value));

        return match ($value) {
            'M', 'MASCULINO' => 'M',
            'F', 'FEMENINO' => 'F',
            default => null,
        };
    }

    protected function authorityType(mixed $value): ?string
    {
        $value = mb_strtoupper(trim((string) $value));

        return in_array($value, ['PRESIDENTE', 'GERENTE'], true) ? $value : null;
    }

    protected function unit(mixed $value): ?string
    {
        $value = mb_strtoupper(trim((string) $value));
        foreach (self::UNITS as $unit) {
            if (mb_strtoupper($unit) === $value) {
                return $unit;
            }
        }

        return null;
    }

    protected function splitIdentity(?string $value): array
    {
        $value = trim((string) $value);
        $prefix = null;

        if (preg_match('/^([VEJPG])[\s\-\.]*(.*)$/iu', $value, $matches)) {
            $prefix = strtoupper($matches[1]);
            $value = $matches[2];
        }

        $number = preg_replace('/\D/', '', $value) ?? '';

        return [$prefix, $number];
    }

    protected function activeFlag(mixed $value): ?string
    {
        $value = mb_strtoupper(trim((string) $value));

        return match ($value) {
            'S', 'ACTIVE', 'ACTIVO' => 'S',
            'N', 'INACTIVE', 'INACTIVO' => 'N',
            default => null,
        };
    }

    protected function payload(Authority $authority): array
    {
        $active = strtoupper((string) $authority->active) === 'S';

        return [
            'id'                   => $authority->id,
            'cedula_prefix'        => $authority->cedula_prefix,
            'cedula'               => $authority->cedula,
            'rif_prefix'           => $authority->rif_prefix,
            'rif'                  => $authority->rif,
            'name'                 => $authority->name,
            'title'                => $authority->title,
            'last_name'            => $authority->last_name,
            'gender'               => $authority->gender,
            'gender_label'         => $authority->isFemale() ? 'Femenino' : 'Masculino',
            'authority_type'       => $authority->authority_type,
            'authority_type_label' => $authority->authority_type === 'GERENTE' ? 'Gerente' : 'Presidente',
            'resolution'           => $authority->resolution,
            'signature_resolution' => $authority->signature_resolution,
            'unit'                 => $authority->unit,
            'active'               => $active ? 'S' : 'N',
            'status'               => $active ? 'active' : 'inactive',
            'status_label'         => $active ? 'Activo' : 'Inactivo',
            'is_active'            => $active,
        ];
    }
}
