<?php

namespace App\Http\Controllers;

use App\Models\Ctu;
use App\Models\Municipality;
use App\Models\Neighborhood;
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
        $data = State::where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name', 'code']);

        return $this->returnOne('Estados obtenidos.', 200, $data);
    }

    public function municipalities(int $state)
    {
        $data = Municipality::where('state_id', $state)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name', 'code']);

        return $this->returnOne('Municipios obtenidos.', 200, $data);
    }

    public function parishes(int $municipality)
    {
        $data = Parish::where('municipality_id', $municipality)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name', 'code']);

        return $this->returnOne('Parroquias obtenidas.', 200, $data);
    }

    public function sectors(int $parish)
    {
        $data = SectorUd::where('parish_id', $parish)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get(['id', 'name', 'code']);

        return $this->returnOne('Sectores obtenidos.', 200, $data);
    }

    public function ctusBySector(int $sector)
    {
        $sectorModel = SectorUd::find($sector);

        if (! $sectorModel) {
            return $this->returnOne('Sector no encontrado.', 404, null);
        }

        $ctuIds = DB::connection('sibi')->table('ctu_sectors')
            ->where('sector_id', $sectorModel->id)
            ->where('status', self::ACTIVE)
            ->pluck('ctu_id');

        $ctus = Ctu::whereIn('id', $ctuIds)
            ->where('status', self::ACTIVE)
            ->orderBy('name', self::ASC)
            ->get();

        return $this->returnOne('CTU del sector obtenidos.', 200, $ctus);
    }

    public function neighborhoods()
    {
        $data = Neighborhood::orderBy('name', self::ASC)
            ->get(['id', 'code', 'name']);

        return $this->returnOne('Barrios obtenidos.', 200, $data);
    }

    public function storeState(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), $this->nameAndCodeRules('/^\d{2}$/'));
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if (State::where('code', $http->code)->exists()) {
            return $this->returnOne('Ya existe un estado con ese código.', 409, null);
        }

        $state = State::create($this->catalogAttributes($http));

        return $this->returnOne('Estado registrado correctamente.', 201, $this->statePayload($state));
    }

    public function updateState(HttpRequest $http, int $id)
    {
        $state = State::find($id);
        if (! $state) {
            return $this->returnOne('Estado no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), $this->nameAndCodeRules('/^\d{2}$/', partial: true));
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        if (isset($data['code']) && State::where('code', $data['code'])->where('id', '!=', $state->id)->exists()) {
            return $this->returnOne('Ya existe un estado con ese código.', 409, null);
        }

        $state->update($this->withActor($data, $http, creating: false));

        return $this->returnOne('Estado actualizado correctamente.', 200, $this->statePayload($state->fresh()));
    }

    public function storeMunicipality(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            ...$this->nameAndCodeRules('/^\d{2}$/'),
            'state_id' => ['required', 'integer', 'exists:ambiente.states,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if (Municipality::where('state_id', $http->state_id)->where('code', $http->code)->exists()) {
            return $this->returnOne('Ya existe un municipio con ese código en el estado.', 409, null);
        }

        $municipality = Municipality::create([
            ...$this->catalogAttributes($http),
            'state_id' => $http->state_id,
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
            ...$this->nameAndCodeRules('/^\d{2}$/', partial: true),
            'state_id' => ['sometimes', 'integer', 'exists:ambiente.states,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $stateId = $data['state_id'] ?? $municipality->state_id;
        $code = $data['code'] ?? $municipality->code;
        $taken = Municipality::where('state_id', $stateId)
            ->where('code', $code)
            ->where('id', '!=', $municipality->id)
            ->exists();
        if ($taken) {
            return $this->returnOne('Ya existe un municipio con ese código en el estado.', 409, null);
        }

        $municipality->update($this->withActor($data, $http, creating: false));

        return $this->returnOne('Municipio actualizado correctamente.', 200, $this->municipalityPayload($municipality->fresh()));
    }

    public function storeParish(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            ...$this->nameAndCodeRules('/^\d{2}$/'),
            'municipality_id' => ['required', 'integer', 'exists:ambiente.municipalities,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if (Parish::where('municipality_id', $http->municipality_id)->where('code', $http->code)->exists()) {
            return $this->returnOne('Ya existe una parroquia con ese código en el municipio.', 409, null);
        }

        $parish = Parish::create([
            ...$this->catalogAttributes($http),
            'municipality_id' => $http->municipality_id,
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
            ...$this->nameAndCodeRules('/^\d{2}$/', partial: true),
            'municipality_id' => ['sometimes', 'integer', 'exists:ambiente.municipalities,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $municipalityId = $data['municipality_id'] ?? $parish->municipality_id;
        $code = $data['code'] ?? $parish->code;
        $taken = Parish::where('municipality_id', $municipalityId)
            ->where('code', $code)
            ->where('id', '!=', $parish->id)
            ->exists();
        if ($taken) {
            return $this->returnOne('Ya existe una parroquia con ese código en el municipio.', 409, null);
        }

        $parish->update($this->withActor($data, $http, creating: false));

        return $this->returnOne('Parroquia actualizada correctamente.', 200, $this->parishPayload($parish->fresh()));
    }

    public function storeSector(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            ...$this->nameAndCodeRules('/^\d{3}$/'),
            'parish_id' => ['required', 'integer', 'exists:ambiente.parishes,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if ($this->sectorCodeTaken((int) $http->parish_id, $http->code)) {
            return $this->returnOne('Ya existe un sector con ese código en la parroquia.', 409, null);
        }

        $sector = SectorUd::create([
            ...$this->catalogAttributes($http),
            'parish_id' => $http->parish_id,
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
            ...$this->nameAndCodeRules('/^\d{3}$/', partial: true),
            'parish_id' => ['sometimes', 'integer', 'exists:ambiente.parishes,id'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $parishId = (int) ($data['parish_id'] ?? $sector->parish_id);
        $code = $data['code'] ?? $sector->code;
        if ($this->sectorCodeTaken($parishId, $code, $sector->id)) {
            return $this->returnOne('Ya existe un sector con ese código en la parroquia.', 409, null);
        }

        $sector->update($this->withActor($data, $http, creating: false));

        return $this->returnOne('Sector actualizado correctamente.', 200, $this->sectorPayload($sector->fresh()));
    }

    private function nameAndCodeRules(string $codePattern, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'code' => [$required, 'regex:'.$codePattern],
        ];
    }

    private function catalogAttributes(HttpRequest $http): array
    {
        $actor = $this->actorName($http);

        return [
            'name' => $http->name,
            'code' => $http->code,
            'status' => self::ACTIVE,
            'name_user_created' => $actor,
            'name_user_updated' => $actor,
        ];
    }

    private function withActor(array $data, HttpRequest $http, bool $creating): array
    {
        $data['name_user_updated'] = $this->actorName($http);
        if ($creating) {
            $data['name_user_created'] = $data['name_user_updated'];
            $data['status'] = self::ACTIVE;
        }

        return $data;
    }

    private function sectorCodeTaken(int $parishId, string $code, ?int $ignoreId = null): bool
    {
        return SectorUd::where('parish_id', $parishId)
            ->where('code', $code)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function statePayload(State $state): array
    {
        return [
            'id' => $state->id,
            'code' => $state->code,
            'name' => $state->name,
            'status' => $state->status,
        ];
    }

    private function municipalityPayload(Municipality $municipality): array
    {
        return [
            'id' => $municipality->id,
            'code' => $municipality->code,
            'name' => $municipality->name,
            'state_id' => $municipality->state_id,
            'status' => $municipality->status,
        ];
    }

    private function parishPayload(Parish $parish): array
    {
        return [
            'id' => $parish->id,
            'code' => $parish->code,
            'name' => $parish->name,
            'municipality_id' => $parish->municipality_id,
            'status' => $parish->status,
        ];
    }

    private function sectorPayload(SectorUd $sector): array
    {
        return [
            'id' => $sector->id,
            'code' => $sector->code,
            'name' => $sector->name,
            'parish_id' => $sector->parish_id,
            'status' => $sector->status,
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
