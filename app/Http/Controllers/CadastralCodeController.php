<?php

namespace App\Http\Controllers;

use App\Models\Municipality;
use App\Models\Parish;
use App\Models\SectorUd;
use App\Models\State;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CadastralCodeController extends ApiController
{
    public function states()
    {
        $data = State::query()->orderBy('name')->get()
            ->map(fn (State $state) => $this->statePayload($state));

        return $this->returnOne('Estados obtenidos.', 200, $data);
    }

    public function showState(int $id)
    {
        $state = State::find($id);
        if (! $state) {
            return $this->returnOne('Estado no encontrado.', 404, null);
        }

        return $this->returnOne('Estado obtenido.', 200, $this->statePayload($state));
    }

    public function storeState(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'code' => ['required', 'regex:/^\d{2}$/'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if (State::where('cod_state', $http->code)->exists()) {
            return $this->returnOne('Ya existe un estado con ese código.', 409, null);
        }

        $actor = $this->actorName($http);
        $state = State::create([
            'name' => $http->name,
            'cod_state' => $http->code,
            'status' => self::ACTIVE,
            'name_user_created' => $actor,
            'name_user_updated' => $actor,
        ]);

        return $this->returnOne('Estado registrado correctamente.', 201, $this->statePayload($state));
    }

    public function updateState(HttpRequest $http, int $id)
    {
        $state = State::find($id);
        if (! $state) {
            return $this->returnOne('Estado no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'code' => ['sometimes', 'required', 'regex:/^\d{2}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        if (isset($data['code']) && State::where('cod_state', $data['code'])->where('id', '!=', $state->id)->exists()) {
            return $this->returnOne('Ya existe un estado con ese código.', 409, null);
        }

        $this->fillCodeAndName($state, $data, 'cod_state', $http);

        return $this->returnOne('Estado actualizado correctamente.', 200, $this->statePayload($state->fresh()));
    }

    public function municipalities(HttpRequest $http)
    {
        $query = Municipality::query()->orderBy('name');
        if ($http->filled('state_id')) {
            $query->where('state_id', $http->state_id);
        }

        $data = $query->get()->map(fn (Municipality $municipality) => $this->municipalityPayload($municipality));

        return $this->returnOne('Municipios obtenidos.', 200, $data);
    }

    public function showMunicipality(int $id)
    {
        $municipality = Municipality::find($id);
        if (! $municipality) {
            return $this->returnOne('Municipio no encontrado.', 404, null);
        }

        return $this->returnOne('Municipio obtenido.', 200, $this->municipalityPayload($municipality));
    }

    public function storeMunicipality(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'state_id' => ['required', 'integer', 'exists:ambiente.states,id'],
            'code' => ['required', 'regex:/^\d{2}$/'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if ($this->municipalityCodeTaken((int) $http->state_id, $http->code)) {
            return $this->returnOne('Ya existe un municipio con ese código en el estado.', 409, null);
        }

        $actor = $this->actorName($http);
        $municipality = Municipality::create([
            'name' => $http->name,
            'cod_municipality' => $http->code,
            'state_id' => $http->state_id,
            'status' => self::ACTIVE,
            'name_user_created' => $actor,
            'name_user_updated' => $actor,
        ]);

        return $this->returnOne('Municipio registrado correctamente.', 201, $this->municipalityPayload($municipality));
    }

    public function updateMunicipality(HttpRequest $http, int $id)
    {
        $municipality = Municipality::find($id);
        if (! $municipality) {
            return $this->returnOne('Municipio no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'state_id' => ['sometimes', 'required', 'integer', 'exists:ambiente.states,id'],
            'code' => ['sometimes', 'required', 'regex:/^\d{2}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $stateId = (int) ($data['state_id'] ?? $municipality->state_id);
        $code = $data['code'] ?? $municipality->cod_municipality;
        if ($code && $this->municipalityCodeTaken($stateId, $code, $municipality->id)) {
            return $this->returnOne('Ya existe un municipio con ese código en el estado.', 409, null);
        }

        if (isset($data['state_id'])) {
            $municipality->state_id = $data['state_id'];
        }
        $this->fillCodeAndName($municipality, $data, 'cod_municipality', $http);

        return $this->returnOne('Municipio actualizado correctamente.', 200, $this->municipalityPayload($municipality->fresh()));
    }

    public function parishes(HttpRequest $http)
    {
        $query = Parish::query()->orderBy('name');
        if ($http->filled('municipality_id')) {
            $query->where('municipality_id', $http->municipality_id);
        }

        $data = $query->get()->map(fn (Parish $parish) => $this->parishPayload($parish));

        return $this->returnOne('Parroquias obtenidas.', 200, $data);
    }

    public function showParish(int $id)
    {
        $parish = Parish::find($id);
        if (! $parish) {
            return $this->returnOne('Parroquia no encontrada.', 404, null);
        }

        return $this->returnOne('Parroquia obtenida.', 200, $this->parishPayload($parish));
    }

    public function storeParish(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'municipality_id' => ['required', 'integer', 'exists:ambiente.municipalities,id'],
            'code' => ['required', 'regex:/^\d{2}$/'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if ($this->parishCodeTaken((int) $http->municipality_id, $http->code)) {
            return $this->returnOne('Ya existe una parroquia con ese código en el municipio.', 409, null);
        }

        $actor = $this->actorName($http);
        $parish = Parish::create([
            'name' => $http->name,
            'cod_parish' => $http->code,
            'municipality_id' => $http->municipality_id,
            'status' => self::ACTIVE,
            'name_user_created' => $actor,
            'name_user_updated' => $actor,
        ]);

        return $this->returnOne('Parroquia registrada correctamente.', 201, $this->parishPayload($parish));
    }

    public function updateParish(HttpRequest $http, int $id)
    {
        $parish = Parish::find($id);
        if (! $parish) {
            return $this->returnOne('Parroquia no encontrada.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'municipality_id' => ['sometimes', 'required', 'integer', 'exists:ambiente.municipalities,id'],
            'code' => ['sometimes', 'required', 'regex:/^\d{2}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $municipalityId = (int) ($data['municipality_id'] ?? $parish->municipality_id);
        $code = $data['code'] ?? $parish->cod_parish;
        if ($code && $this->parishCodeTaken($municipalityId, $code, $parish->id)) {
            return $this->returnOne('Ya existe una parroquia con ese código en el municipio.', 409, null);
        }

        if (isset($data['municipality_id'])) {
            $parish->municipality_id = $data['municipality_id'];
        }
        $this->fillCodeAndName($parish, $data, 'cod_parish', $http);

        return $this->returnOne('Parroquia actualizada correctamente.', 200, $this->parishPayload($parish->fresh()));
    }

    public function sectors(HttpRequest $http)
    {
        $query = SectorUd::query()->orderBy('name');
        if ($http->filled('parish_id')) {
            $query->where('parish_id', $http->parish_id);
        }

        $data = $query->get()->map(fn (SectorUd $sector) => $this->sectorPayload($sector));

        return $this->returnOne('Sectores obtenidos.', 200, $data);
    }

    public function showSector(int $id)
    {
        $sector = SectorUd::with('parish.municipality.state')->find($id);
        if (! $sector) {
            return $this->returnOne('Sector no encontrado.', 404, null);
        }

        return $this->returnOne('Código catastral obtenido.', 200, $this->screenPayload($sector));
    }

    public function storeSector(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'parish_id' => ['required', 'integer', 'exists:ambiente.parishes,id'],
            'code' => ['required', 'regex:/^\d{3}$/'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if ($this->sectorCodeTaken((int) $http->parish_id, $http->code)) {
            return $this->returnOne('Ya existe un sector con ese código en la parroquia.', 409, null);
        }

        $actor = $this->actorName($http);
        $sector = SectorUd::create([
            'name' => $http->name,
            'code' => $http->code,
            'cod_sector' => $http->code,
            'parish_id' => $http->parish_id,
            'status' => self::ACTIVE,
            'name_user_created' => $actor,
            'name_user_updated' => $actor,
        ]);

        return $this->returnOne('Sector registrado correctamente.', 201, $this->sectorPayload($sector));
    }

    public function updateSector(HttpRequest $http, int $id)
    {
        $sector = SectorUd::find($id);
        if (! $sector) {
            return $this->returnOne('Sector no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'parish_id' => ['sometimes', 'required', 'integer', 'exists:ambiente.parishes,id'],
            'code' => ['sometimes', 'required', 'regex:/^\d{3}$/'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $parishId = (int) ($data['parish_id'] ?? $sector->parish_id);
        $code = $data['code'] ?? $sector->cod_sector;
        if ($code && $this->sectorCodeTaken($parishId, $code, $sector->id)) {
            return $this->returnOne('Ya existe un sector con ese código en la parroquia.', 409, null);
        }

        if (isset($data['parish_id'])) {
            $sector->parish_id = $data['parish_id'];
        }
        if (isset($data['code'])) {
            $sector->cod_sector = $data['code'];
            $sector->code = $data['code'];
        }
        if (isset($data['name'])) {
            $sector->name = $data['name'];
        }
        $sector->name_user_updated = $this->actorName($http);
        $sector->save();

        return $this->returnOne('Sector actualizado correctamente.', 200, $this->sectorPayload($sector->fresh()));
    }

    /**
     * Alta del formulario completo: estado, municipio, parroquia y sector.
     * El código no se usa como id.
     */
    public function store(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'state_code' => ['required', 'regex:/^\d{2}$/'],
            'state_name' => ['required', 'string', 'max:255'],
            'municipality_code' => ['required', 'regex:/^\d{2}$/'],
            'municipality_name' => ['required', 'string', 'max:255'],
            'parish_code' => ['required', 'regex:/^\d{2}$/'],
            'parish_name' => ['required', 'string', 'max:255'],
            'sector_code' => ['required', 'regex:/^\d{3}$/'],
            'sector_name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $actor = $this->actorName($http);

        DB::connection('ambiente')->beginTransaction();
        try {
            $state = State::where('cod_state', $http->state_code)->first();
            if (! $state) {
                $state = State::create([
                    'name' => $http->state_name,
                    'cod_state' => $http->state_code,
                    'status' => self::ACTIVE,
                    'name_user_created' => $actor,
                    'name_user_updated' => $actor,
                ]);
            }

            $municipality = Municipality::where('state_id', $state->id)
                ->where('cod_municipality', $http->municipality_code)
                ->first();
            if (! $municipality) {
                $municipality = Municipality::create([
                    'name' => $http->municipality_name,
                    'cod_municipality' => $http->municipality_code,
                    'state_id' => $state->id,
                    'status' => self::ACTIVE,
                    'name_user_created' => $actor,
                    'name_user_updated' => $actor,
                ]);
            }

            $parish = Parish::where('municipality_id', $municipality->id)
                ->where('cod_parish', $http->parish_code)
                ->first();
            if (! $parish) {
                $parish = Parish::create([
                    'name' => $http->parish_name,
                    'cod_parish' => $http->parish_code,
                    'municipality_id' => $municipality->id,
                    'status' => self::ACTIVE,
                    'name_user_created' => $actor,
                    'name_user_updated' => $actor,
                ]);
            }

            if ($this->sectorCodeTaken($parish->id, $http->sector_code)) {
                DB::connection('ambiente')->rollBack();

                return $this->returnOne('Ya existe un sector con ese código en la parroquia.', 409, null);
            }

            $sector = SectorUd::create([
                'name' => $http->sector_name,
                'code' => $http->sector_code,
                'cod_sector' => $http->sector_code,
                'parish_id' => $parish->id,
                'status' => self::ACTIVE,
                'name_user_created' => $actor,
                'name_user_updated' => $actor,
            ]);

            DB::connection('ambiente')->commit();
        } catch (\Exception $e) {
            DB::connection('ambiente')->rollBack();

            return $this->returnOne('Error al registrar el código catastral.', 500, $e->getMessage());
        }

        $sector->setRelation('parish', $parish);
        $parish->setRelation('municipality', $municipality);
        $municipality->setRelation('state', $state);

        return $this->returnOne('Código catastral registrado correctamente.', 201, $this->screenPayload($sector));
    }

    private function fillCodeAndName($model, array $data, string $column, HttpRequest $http): void
    {
        if (isset($data['code'])) {
            $model->{$column} = $data['code'];
        }
        if (isset($data['name'])) {
            $model->name = $data['name'];
        }
        $model->name_user_updated = $this->actorName($http);
        $model->save();
    }

    private function municipalityCodeTaken(int $stateId, string $code, ?int $ignoreId = null): bool
    {
        return Municipality::where('state_id', $stateId)
            ->where('cod_municipality', $code)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function parishCodeTaken(int $municipalityId, string $code, ?int $ignoreId = null): bool
    {
        return Parish::where('municipality_id', $municipalityId)
            ->where('cod_parish', $code)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function sectorCodeTaken(int $parishId, string $code, ?int $ignoreId = null): bool
    {
        return SectorUd::where('parish_id', $parishId)
            ->where(function ($query) use ($code) {
                $query->where('cod_sector', $code)->orWhere('code', $code);
            })
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function statePayload(State $state): array
    {
        return [
            'id' => $state->id,
            'code' => $state->cod_state,
            'name' => $state->name,
            'status' => $state->status,
        ];
    }

    private function municipalityPayload(Municipality $municipality): array
    {
        return [
            'id' => $municipality->id,
            'code' => $municipality->cod_municipality,
            'name' => $municipality->name,
            'state_id' => $municipality->state_id,
            'status' => $municipality->status,
        ];
    }

    private function parishPayload(Parish $parish): array
    {
        return [
            'id' => $parish->id,
            'code' => $parish->cod_parish,
            'name' => $parish->name,
            'municipality_id' => $parish->municipality_id,
            'status' => $parish->status,
        ];
    }

    private function sectorPayload(SectorUd $sector): array
    {
        return [
            'id' => $sector->id,
            'code' => $sector->cod_sector ?: $sector->code,
            'name' => $sector->name,
            'parish_id' => $sector->parish_id,
            'status' => $sector->status,
        ];
    }

    private function screenPayload(SectorUd $sector): array
    {
        $parish = $sector->parish;
        $municipality = $parish?->municipality;
        $state = $municipality?->state;

        return [
            'state' => $state ? $this->statePayload($state) : null,
            'municipality' => $municipality ? $this->municipalityPayload($municipality) : null,
            'parish' => $parish ? $this->parishPayload($parish) : null,
            'sector' => $this->sectorPayload($sector),
        ];
    }

    private function actorName(HttpRequest $http): string
    {
        $token = $http->bearerToken();
        if (! is_string($token) || ! str_contains($token, '|')) {
            return 'sibi';
        }

        try {
            return $this->user_token($token)?->name ?: 'sibi';
        } catch (\Throwable) {
            return 'sibi';
        }
    }
}
