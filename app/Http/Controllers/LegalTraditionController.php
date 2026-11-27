<?php

namespace App\Http\Controllers;

use App\Models\LegalTradition;
use App\Models\SectorUd;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LegalTraditionController extends ApiController
{
    public function index()
    {
        $data = LegalTradition::query()->orderBy('office')->get()->map(fn (LegalTradition $registry) => $this->payload($registry));

        return $this->returnOne('Oficinas de tradición legal obtenidas.', 200, $data);
    }

    public function show(int $id)
    {
        $registry = LegalTradition::find($id);
        if (! $registry) {
            return $this->returnOne('Oficina de tradición legal no encontrada.', 404, null);
        }

        return $this->returnOne('Oficina de tradición legal obtenida.', 200, $this->payload($registry));
    }

    public function store(HttpRequest $http)
    {
        $validator = Validator::make($this->frontAttributes($http->all()), $this->rules());
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $registry = LegalTradition::create($validator->validated());

        return $this->returnOne('Oficina de tradición legal registrada.', 201, $this->payload($registry));
    }

    public function update(HttpRequest $http, int $id)
    {
        $registry = LegalTradition::find($id);
        if (! $registry) {
            return $this->returnOne('Oficina de tradición legal no encontrada.', 404, null);
        }

        $validator = Validator::make($this->frontAttributes($http->all()), $this->rules(partial: true));
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $registry->update($data);

        return $this->returnOne('Oficina de tradición legal actualizada.', 200, $this->payload($registry->fresh()));
    }

    public function updateStatus(HttpRequest $http, int $id)
    {
        $registry = LegalTradition::find($id);
        if (! $registry) {
            return $this->returnOne('Oficina de tradición legal no encontrada.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $registry->update([
            'is_active' => $http->boolean('is_active'),
        ]);

        return $this->returnOne('Estado actualizado.', 200, $this->payload($registry->fresh()));
    }

    /**
     * GET /api/v1/legal-traditions/{id}/sectors
     * UD actuales de la oficina.
     */
    public function sectors(int $id)
    {
        $registry = LegalTradition::find($id);
        if (! $registry) {
            return $this->returnOne('Oficina de tradición legal no encontrada.', 404, null);
        }

        return $this->returnOne('UD asociados a la oficina obtenidos.', 200, $this->currentSectors($registry));
    }

    public function storeSector(HttpRequest $http, int $id)
    {
        $registry = LegalTradition::find($id);
        if (! $registry) {
            return $this->returnOne('Oficina de tradición legal no encontrada.', 404, null);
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

        $existing = DB::connection('sibi')->table('legal_tradition_sectors')
            ->where('legal_tradition_id', $registry->id)
            ->where('sector_id', $sector->id)
            ->first();

        if ($existing && ($existing->status ?? self::ACTIVE) === self::ACTIVE) {
            return $this->returnOne('Este sector ya está asociado a la oficina.', 409, null);
        }

        if ($existing) {
            DB::connection('sibi')->table('legal_tradition_sectors')
                ->where('legal_tradition_id', $registry->id)
                ->where('sector_id', $sector->id)
                ->update(['status' => self::ACTIVE]);
        } else {
            DB::connection('sibi')->table('legal_tradition_sectors')->insert([
                'legal_tradition_id' => $registry->id,
                'sector_id'   => $sector->id,
                'status'      => self::ACTIVE,
            ]);
        }

        return $this->returnOne('Sector asociado a la oficina.', 201, $this->currentSectors($registry));
    }

    protected function frontAttributes(array $input): array
    {
        if (array_key_exists('date', $input)) {
            $input['registry_date'] = $input['date'];
            unset($input['date']);
        }

        if (array_key_exists('registration_number', $input)) {
            $number = $input['registration_number'];
            $input['registry_number'] = ($number === null || $number === '') ? null : (string) $number;
            unset($input['registration_number']);
        }

        if (array_key_exists('tome', $input)) {
            $tome = $input['tome'];
            $input['volume'] = ($tome === null || $tome === '') ? null : (string) $tome;
            unset($input['tome']);
        }

        return $input;
    }

    protected function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'office'          => [$required, 'string', 'max:100'],
            'registry_date'   => ['nullable', 'date'],
            'registry_number' => ['nullable', 'string'],
            'folios'          => ['nullable', 'string', 'max:30'],
            'protocol'        => ['nullable', 'string', 'max:20'],
            'volume'          => ['nullable', 'string', 'max:5'],
            'quarter'         => ['nullable', 'string', 'max:10'],
            'year'            => ['nullable', 'string', 'max:4'],
            'registrar'       => ['nullable', 'string', 'max:50'],
            'position'        => ['nullable', 'string', 'max:100'],
            'city'            => ['nullable', 'string', 'max:50'],
            'address'         => ['nullable', 'string', 'max:255'],
            'cancellation'    => ['nullable', 'string'],
        ];
    }

    protected function payload(LegalTradition $registry): array
    {
        return [
            'id'              => $registry->id,
            'office'          => $registry->office,
            'date'            => optional($registry->registry_date)->format('Y-m-d'),
            'registration_number' => $registry->registry_number,
            'folios'          => $registry->folios,
            'protocol'        => $registry->protocol,
            'tome'            => $registry->volume,
            'quarter'         => $registry->quarter,
            'year'            => $registry->year,
            'registrar'       => $registry->registrar,
            'position'        => $registry->position,
            'city'            => $registry->city,
            'address'         => $registry->address,
            'cancellation'    => $registry->cancellation,
            'is_active'       => (bool) $registry->is_active,
        ];
    }

    protected function currentSectors(LegalTradition $registry): array
    {
        $links = DB::connection('sibi')->table('legal_tradition_sectors')
            ->where('legal_tradition_id', $registry->id)
            ->where('status', self::ACTIVE)
            ->orderBy('sector_id')
            ->get();

        return [
            'id'              => $registry->id,
            'office'          => $registry->office,
            'date'            => optional($registry->registry_date)->format('Y-m-d'),
            'registration_number' => $registry->registry_number,
            'sectors'         => $links->map(fn ($link) => $this->sectorPayload($link))->filter()->values(),
        ];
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

    protected function sectorPayload(?object $link): ?array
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
}
