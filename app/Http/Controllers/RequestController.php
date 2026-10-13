<?php

namespace App\Http\Controllers;

use App\Models\Request;
use App\Models\RequestStatus;
use App\Models\SectorUd;      // 👈 reemplaza a Sector
use App\Models\State;
use App\Models\Municipality;
use App\Models\Parish;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RequestController extends ApiController
{
    /**
     * GET /api/sibi/requests
     */
    public function index(HttpRequest $httpRequest)
    {
        $query = Request::query()
            ->with(['person', 'requestType', 'adjudication', 'regularizationType']);

        $query = $this->withSearch($query, ['request_number']);
        $query = $this->withSort($query, 'date', self::DESC);

        if ($httpRequest->filled('request_type_id')) {
            $query->where('request_type_id', $httpRequest->request_type_id);
        }
        if ($httpRequest->filled('state_id')) {
            $query->where('state_id', $httpRequest->state_id);
        }
        if ($httpRequest->filled('municipality_id')) {
            $query->where('municipality_id', $httpRequest->municipality_id);
        }
        if ($httpRequest->filled('parish_id')) {
            $query->where('parish_id', $httpRequest->parish_id);
        }

        $data = $query->paginate($httpRequest->per_page ?? 15);

        $this->attachLocation($data->getCollection());

        return $this->returnOne('Solicitudes obtenidas.', 200, $this->getStruct($data));
    }

    /**
     * POST /api/sibi/requests
     */
    public function store(HttpRequest $httpRequest)
    {
        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'required|date',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'required|string|max:25|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|string|max:25|exists:sibi.adjudications,id',
            'request_type_id'        => 'required|string|size:1|exists:sibi.request_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'required|integer',
            'municipality_id'        => 'required|integer',
            'parish_id'              => 'required|integer',
            // 👇 FK real en BD: sector_id apunta a sector_uds.id_sector_ud
            'sector_id'              => 'required|integer|exists:sibi.sector_uds,id_sector_ud',
            'neighborhood_id'        => 'nullable|integer|exists:sibi.neighborhoods,id',
            'manzana'                => 'required|string|max:50',
            'sector_text'            => 'nullable|string|max:100',
            'parcela'                => 'required|string|max:50',
            'urb_o_sector'           => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if (! $this->locationIsValid($httpRequest->state_id, $httpRequest->municipality_id, $httpRequest->parish_id)) {
            return $this->returnOne('La ubicación seleccionada no es válida.', 422, null);
        }

        $data = $this->completeSolicitud($validator->validated());
        if ($data instanceof \Illuminate\Http\JsonResponse) {
            return $data;
        }

        DB::connection('sibi')->beginTransaction();

        try {

            $kind = ($data['request_type_id'] ?? 'U') === 'R' ? 'rural' : 'urban';
            $data['request_number'] = $this->generateRequestNumber($kind);

            $request = Request::create($data);

            RequestStatus::record($request->request_number, 1, 'Solicitud recibida.');

            DB::connection('sibi')->commit();

            $this->attachLocation(collect([$request]));

            return $this->returnOne('Solicitud registrada correctamente.', 201, $request);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/sibi/requests/{request_number}
     */
    public function show(string $requestNumber)
    {
        $request = Request::with([
            'person.legalEntity',
            'ctu',
            'adjudication',
            'regularizationType',
            'requestType',
            'sectorUd',                  // 👈 relación renombrada
            'neighborhood',
            'statuses.status',
            'applicants.person',
            'familyMembers.familyPerson',
        ])->find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $this->attachLocation(collect([$request]));

        return $this->returnOne('Solicitud obtenida.', 200, $request);
    }

    /**
     * PUT /api/sibi/requests/{request_number}
     */
    public function update(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'sometimes|date',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'sometimes|string|max:25|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|string|max:25|exists:sibi.adjudications,id',
            'request_type_id'        => 'sometimes|string|size:1|exists:sibi.request_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'sometimes|integer',
            'municipality_id'        => 'sometimes|integer',
            'parish_id'              => 'sometimes|integer',
            'sector_id'              => 'sometimes|integer|exists:sibi.sector_uds,id_sector_ud',
            'neighborhood_id'        => 'nullable|integer|exists:sibi.neighborhoods,id',
            'manzana'                => 'sometimes|string|max:50',
            'sector_text'            => 'nullable|string|max:100',
            'parcela'                => 'sometimes|string|max:50',
            'urb_o_sector'           => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = array_merge($request->only([
            'date', 'ctu_id', 'regularization_type_id', 'adjudication_id',
            'request_type_id', 'notes', 'state_id', 'municipality_id', 'parish_id',
            'sector_id', 'neighborhood_id', 'manzana', 'sector_text', 'parcela', 'urb_o_sector',
        ]), $validator->validated());

        if (! $this->locationIsValid($data['state_id'] ?? null, $data['municipality_id'] ?? null, $data['parish_id'] ?? null)) {
            return $this->returnOne('La ubicación seleccionada no es válida.', 422, null);
        }

        $data = $this->completeSolicitud($data);
        if ($data instanceof \Illuminate\Http\JsonResponse) {
            return $data;
        }

        $request->update($data);

        $fresh = $request->fresh();
        $this->attachLocation(collect([$fresh]));

        return $this->returnOne('Solicitud actualizada correctamente.', 200, $fresh);
    }

    /**
     * DELETE /api/sibi/requests/{request_number}
     */
    public function destroy(string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            // Eliminar dependencias (por si no hay ON DELETE CASCADE)
            DB::connection('sibi')->table('request_statuses')->where('request_number', $requestNumber)->delete();
            DB::connection('sibi')->table('adjudicators')->where('request_number', $requestNumber)->delete();
            DB::connection('sibi')->table('families')->where('request_number', $requestNumber)->delete();

            $request->delete();

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitud eliminada correctamente.', 200, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al eliminar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * Genera el número de solicitud.
     * Formato: {año}{prefijo}{consecutivo} → 2026SU0001
     */
    protected function generateRequestNumber(string $type = 'urban'): string
    {
        $prefixes = [
            'urban' => 'SU',
            'rural' => 'SR',
        ];

        $year   = now()->format('Y');
        $suffix = $prefixes[$type] ?? 'SU';
        $prefix = $year . $suffix;   // → "2026SU"

        $last = Request::where('request_number', 'like', "{$prefix}%")
            ->orderByDesc('request_number')
            ->lockForUpdate()
            ->first();

        $consecutive = 1;

        if ($last) {
            $num = (int) substr($last->request_number, strlen($prefix));
            $consecutive = $num + 1;
        }

        return $prefix . str_pad($consecutive, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Completa y valida los datos de la solicitud
     * usando el modelo real: SectorUd + relación ctus vía uds_ctu.
     */
    protected function completeSolicitud(array $data)
    {
        $sectorUd = SectorUd::with('ctus')
            ->where('id_sector_ud', $data['sector_id'] ?? null)      // PK real
            ->where('idparroquia', $data['parish_id'] ?? null)       // FK real a parishes
            ->first();

        if (! $sectorUd) {
            return $this->returnOne('El sector/UD no pertenece a la parroquia seleccionada.', 422, null);
        }

        $ctuIds = $sectorUd->ctus->pluck('id');
        if ($ctuIds->isEmpty()) {
            return $this->returnOne('El sector/UD no tiene un CTU asociado. No se puede completar la solicitud.', 422, null);
        }

        if (empty($data['ctu_id'])) {
            if ($ctuIds->count() > 1) {
                return $this->returnOne('Debe seleccionar el CTU del sector/UD.', 422, null);
            }
            $data['ctu_id'] = $ctuIds->first();
        } elseif (! $ctuIds->contains(fn ($id) => (int) $id === (int) $data['ctu_id'])) {
            return $this->returnOne('El CTU no corresponde al sector/UD seleccionado.', 422, null);
        }

        if (($data['regularization_type_id'] ?? null) === 'RESIDENCIAL') {
            $data['adjudication_id'] = 'NO APLICA';
        } elseif (empty($data['adjudication_id']) || $data['adjudication_id'] === 'NO APLICA') {
            return $this->returnOne('Debe indicar la forma de adjudicación.', 422, null);
        }

        return $data;
    }

    protected function locationIsValid($stateId, $municipalityId, $parishId): bool
    {
        $stateExists = State::where('id', $stateId)
            ->where('status', self::ACTIVE)
            ->exists();

        $municipalityExists = Municipality::where('id', $municipalityId)
            ->where('state_id', $stateId)
            ->exists();

        $parishExists = Parish::where('id', $parishId)
            ->where('municipality_id', $municipalityId)
            ->exists();

        return $stateExists && $municipalityExists && $parishExists;
    }

    protected function attachLocation($collection): void
    {
        if ($collection->isEmpty()) {
            return;
        }

        $states = State::whereIn('id', $collection->pluck('state_id')->filter()->unique())
            ->pluck('name', 'id');

        $municipalities = Municipality::whereIn('id', $collection->pluck('municipality_id')->filter()->unique())
            ->pluck('name', 'id');

        $parishes = Parish::whereIn('id', $collection->pluck('parish_id')->filter()->unique())
            ->pluck('name', 'id');

        $collection->transform(function ($item) use ($states, $municipalities, $parishes) {
            $item->state_name = $states[$item->state_id] ?? null;
            $item->municipality_name = $municipalities[$item->municipality_id] ?? null;
            $item->parish_name = $parishes[$item->parish_id] ?? null;

            return $item;
        });
    }
}