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
            $state = State::where('code', $http->state_code)->first();
            if (! $state) {
                $state = State::create([
                    'name' => $http->state_name,
                    'code' => $http->state_code,
                    'status' => self::ACTIVE,
                    'name_user_created' => $actor,
                    'name_user_updated' => $actor,
                ]);
            }

            $municipality = Municipality::where('state_id', $state->id)
                ->where('code', $http->municipality_code)
                ->first();
            if (! $municipality) {
                $municipality = Municipality::create([
                    'name' => $http->municipality_name,
                    'code' => $http->municipality_code,
                    'state_id' => $state->id,
                    'status' => self::ACTIVE,
                    'name_user_created' => $actor,
                    'name_user_updated' => $actor,
                ]);
            }

            $parish = Parish::where('municipality_id', $municipality->id)
                ->where('code', $http->parish_code)
                ->first();
            if (! $parish) {
                $parish = Parish::create([
                    'name' => $http->parish_name,
                    'code' => $http->parish_code,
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
