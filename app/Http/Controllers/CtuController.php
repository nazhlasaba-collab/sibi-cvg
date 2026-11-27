<?php

namespace App\Http\Controllers;

use App\Models\Ctu;
use App\Models\SectorUd;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CtuController extends ApiController
{
    public function index()
    {
        $ctus = Ctu::query()->orderBy('name')->get();

        return $this->returnOne('CTU obtenidos.', 200, $ctus);
    }

    public function show(int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        return $this->returnOne('CTU obtenido.', 200, $ctu);
    }

    public function store(HttpRequest $http)
    {
        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules());

        if ($validator->fails()) {
            return $this->returnOne($validator->errors()->first() ?: 'Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $data['representative_id_prefix'] = $data['representative_id_prefix'] ?? 'V';
        $data['status'] = $data['status'] ?? self::ACTIVE;
        $data['registration_order'] = $data['registration_order'] ?? 0;

        $ctu = Ctu::create($data);

        return $this->returnOne('CTU registrado correctamente.', 201, $ctu);
    }

    public function update(HttpRequest $http, int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules($ctu->id, partial: true));

        if ($validator->fails()) {
            return $this->returnOne($validator->errors()->first() ?: 'Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if (array_key_exists('representative_id_prefix', $data) && blank($data['representative_id_prefix'])) {
            $data['representative_id_prefix'] = 'V';
        }
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $ctu->update($data);

        return $this->returnOne('CTU actualizado correctamente.', 200, $ctu->fresh());
    }

    /**
     * GET /api/v1/ctus/{id}/sectors
     * Sectores asociados al CTU, con estado, municipio y parroquia.
     */
    public function sectors(int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        $links = DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('status', self::ACTIVE)
            ->orderBy('sector_id')
            ->get();

        return $this->returnOne('UD asociados al CTU obtenidos.', 200, $this->sectorScreen($ctu, $links));
    }

    /**
     * POST /api/v1/ctus/{id}/sectors
     */
    public function storeSector(HttpRequest $http, int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'state_id'        => 'required|integer|exists:ambiente.states,id',
            'municipality_id' => 'required|integer|exists:ambiente.municipalities,id',
            'parish_id'       => 'required|integer|exists:ambiente.parishes,id',
            'sector_id'       => 'required|integer|exists:ambiente.sectors,id',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $sector = $this->sectorInLocation($data['state_id'], $data['municipality_id'], $data['parish_id'], $data['sector_id']);
        if (! $sector) {
            return $this->returnOne('El sector no pertenece a la parroquia, municipio y estado indicados.', 422, null);
        }

        $existing = DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('sector_id', $sector->id)
            ->first();

        if ($existing && ($existing->status ?? self::ACTIVE) === self::ACTIVE) {
            return $this->returnOne('Este sector ya está asociado al CTU.', 409, null);
        }

        if ($existing) {
            DB::connection('sibi')->table('ctu_sectors')
                ->where('ctu_id', $ctu->id)
                ->where('sector_id', $sector->id)
                ->update([
                    'status'     => self::ACTIVE,
                    'updated_at' => now(),
                ]);
        } else {
            DB::connection('sibi')->table('ctu_sectors')->insert([
                'ctu_id'     => $ctu->id,
                'sector_id'  => $sector->id,
                'status'     => self::ACTIVE,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->returnOne('Sector asociado al CTU.', 201, $this->currentSectors($ctu));
    }

    /**
     * PUT /api/v1/ctus/{id}/sectors/{sector}
     * Cambia el sector asociado.
     */
    public function updateSector(HttpRequest $http, int $id, int $sector)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        $link = DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('sector_id', $sector)
            ->first();

        if (! $link) {
            return $this->returnOne('Este sector no está asociado al CTU.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'state_id'        => 'sometimes|required|integer|exists:ambiente.states,id',
            'municipality_id' => 'sometimes|required|integer|exists:ambiente.municipalities,id',
            'parish_id'       => 'sometimes|required|integer|exists:ambiente.parishes,id',
            'sector_id'       => 'sometimes|required|integer|exists:ambiente.sectors,id',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $current = SectorUd::with('parish.municipality')->find($sector);
        $stateId = $data['state_id'] ?? $current?->parish?->municipality?->state_id;
        $municipalityId = $data['municipality_id'] ?? $current?->parish?->municipality_id;
        $parishId = $data['parish_id'] ?? $current?->parish_id;
        $sectorId = $data['sector_id'] ?? $sector;

        $newSector = $this->sectorInLocation($stateId, $municipalityId, $parishId, $sectorId);
        if (! $newSector) {
            return $this->returnOne('El sector no pertenece a la parroquia, municipio y estado indicados.', 422, null);
        }

        if ((int) $newSector->id !== (int) $sector) {
            $taken = DB::connection('sibi')->table('ctu_sectors')
                ->where('ctu_id', $ctu->id)
                ->where('sector_id', $newSector->id)
                ->exists();

            if ($taken) {
                return $this->returnOne('Este sector ya está asociado al CTU.', 409, null);
            }
        }

        DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('sector_id', $sector)
            ->update([
                'sector_id'  => $newSector->id,
                'updated_at' => now(),
            ]);

        $fresh = DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('sector_id', $newSector->id)
            ->first();

        return $this->returnOne('Sector del CTU actualizado.', 200, $this->sectorPayload($ctu->id, $fresh));
    }

    protected function sectorInLocation($stateId, $municipalityId, $parishId, $sectorId): ?SectorUd
    {
        $sector = SectorUd::with('parish.municipality.state')->find($sectorId);
        if (! $sector || ! $sector->parish || ! $sector->parish->municipality || ! $sector->parish->municipality->state) {
            return null;
        }

        $matches = (int) $sector->parish_id === (int) $parishId
            && (int) $sector->parish->municipality_id === (int) $municipalityId
            && (int) $sector->parish->municipality->state_id === (int) $stateId;

        return $matches ? $sector : null;
    }

    protected function sectorPayload(int $ctuId, ?object $link): ?array
    {
        if (! $link) {
            return null;
        }

        $sector = SectorUd::with('parish.municipality.state')->find($link->sector_id);
        $parish = $sector?->parish;
        $municipality = $parish?->municipality;
        $state = $municipality?->state;

        return [
            'state'        => $state ? ['id' => $state->id, 'name' => $state->name] : null,
            'municipality' => $municipality ? ['id' => $municipality->id, 'name' => $municipality->name] : null,
            'parish'       => $parish ? ['id' => $parish->id, 'name' => $parish->name] : null,
            'sector'       => $sector ? [
                'id'   => $sector->id,
                'code' => $sector->code,
                'name' => $sector->name,
            ] : ['id' => (int) $link->sector_id, 'code' => null, 'name' => null],
        ];
    }

    protected function currentSectors(Ctu $ctu): array
    {
        $links = DB::connection('sibi')->table('ctu_sectors')
            ->where('ctu_id', $ctu->id)
            ->where('status', self::ACTIVE)
            ->orderBy('sector_id')
            ->get();

        return $this->sectorScreen($ctu, $links);
    }

    protected function sectorScreen(Ctu $ctu, $links): array
    {
        return [
            'id'           => $ctu->id,
            'partner_code' => $ctu->partner_code,
            'name'         => $ctu->name,
            'sectors'      => $links->map(fn ($link) => $this->sectorPayload($ctu->id, $link))->filter()->values(),
        ];
    }

    protected function normalize(HttpRequest $http): void
    {
        $input = $http->all();

        if (array_key_exists('reverse_amount', $input) && ! array_key_exists('reserve_amount', $input)) {
            $input['reserve_amount'] = $input['reverse_amount'];
        }
        unset($input['reverse_amount']);

        foreach ($input as $key => $value) {
            if ($value === '') {
                $input[$key] = null;
            }
        }

        $http->replace($input);
    }

    protected function rules(?int $ignoreId = null, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $codeUnique = 'unique:sibi.ctus,partner_code';
        if ($ignoreId) {
            $codeUnique .= ',' . $ignoreId;
        }

        return [
            'partner_code'             => [$required, 'string', 'max:10', $codeUnique],
            'name'                     => [$required, 'string', 'max:50'],
            'representative_name'      => ['nullable', 'string', 'max:40'],
            'representative_id_prefix' => ['nullable', 'string', 'max:1'],
            'representative_id'        => ['nullable', 'string', 'max:11'],
            'position'                 => ['nullable', 'string', 'max:20'],
            'phone'                    => ['nullable', 'string', 'max:50'],
            'purchase_area'            => ['nullable', 'numeric', 'min:0'],
            'reserve_amount'           => ['nullable', 'numeric', 'min:0'],
            'initial_payment'          => ['nullable', 'numeric', 'min:0'],
            'discount'                 => ['nullable', 'numeric', 'min:0'],
            'installment_count'        => ['nullable', 'integer', 'min:0'],
            'registration_number'      => ['nullable', 'string', 'max:10'],
            'protocol'                 => ['nullable', 'string', 'max:60'],
            'office'                   => ['nullable', 'string', 'max:50'],
            'year'                     => ['nullable', 'string', 'max:4'],
            'registration_date'        => ['nullable', 'date'],
            'registration_order'       => ['nullable', 'integer', 'min:0'],
            'quarter'                  => ['nullable', 'string', 'max:40'],
            'status'                   => ['sometimes', 'in:active,inactive'],
        ];
    }
}
