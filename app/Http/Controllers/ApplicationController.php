<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationDeletionHistory;
use App\Models\Ctu;
use App\Models\Adjudication;
use App\Models\ApplicationStatus;
use App\Models\ApplicationType;
use App\Models\RegularizationType;
use App\Models\SectorUd;      
use App\Models\State;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\PersonalAccessToken;
use App\Models\Status;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApplicationController extends ApiController
{
    /**
     * GET /api/sibi/application
     */
    public function index(HttpRequest $httpRequest)
    {
        $query = Application::query()
            ->with([
                'person',
                'applicationType',
                'adjudication',
                'regularizationType',
                'inspections.cadastralCode',
                'inspections.observedCadastralCode',
                'currentStatus.status',
            ]);

        $applicationId = $httpRequest->input('application_id', $httpRequest->input('id'));
        if (filled($applicationId)) {
            $query->where('id', 'ilike', '%' . $applicationId . '%');
        }

        if ($httpRequest->filled('cedula')) {
            $query->whereHas('person', function ($q) use ($httpRequest) {
                $q->where('cedula', 'like', '%' . $httpRequest->cedula . '%');
            });
        }

        if ($httpRequest->filled('name')) {
            $searchName = $httpRequest->name;
            $query->whereHas('person', function ($q) use ($searchName) {
                $q->whereRaw("CONCAT(first_name, ' ', last_name) ILIKE ?", ['%' . $searchName . '%'])
                  ->orWhere('first_name', 'ILIKE', '%' . $searchName . '%')
                  ->orWhere('last_name', 'ILIKE', '%' . $searchName . '%');
            });
        }

        if ($httpRequest->filled('date_from')) {
            $query->whereDate('date', '>=', $httpRequest->date_from);
        }
        if ($httpRequest->filled('date_to')) {
            $query->whereDate('date', '<=', $httpRequest->date_to);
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

        if ($httpRequest->filled('manzana')) {
            $query->where('manzana', 'like', '%' . $httpRequest->manzana . '%');
        }
        if ($httpRequest->filled('parcela')) {
            $query->where('parcela', 'like', '%' . $httpRequest->parcela . '%');
        }

        $this->filterByStatus($query, $httpRequest);

        $this->filterByCadastralCode($query, $httpRequest);

        $query = $this->withSort($query, 'date', self::DESC);

        $data = $query->paginate(20);

        $this->attachCadastralCode($data->getCollection());
        $this->attachLocation($data->getCollection());
        $this->attachCurrentStatus($data->getCollection());

        return $this->returnOne('Solicitudes obtenidas.', 200, $data);
    }

    /**
     * GET /api/sibi/application/statuses/catalog
     * Devuelve el catálogo de estatus para llenar selectores en el frontend.
     */
    public function statusesCatalog()
    {
        $statuses = Status::where('is_active', true)->orderBy('id')->get(['id', 'name']);
        return $this->returnOne('Catálogo de estatus obtenido.', 200, $statuses);
    }

    /**
     * GET /api/v1/application/incomplete
     */
    public function incomplete(HttpRequest $httpRequest)
    {
        $userId = $this->authenticatedSystemUserId($httpRequest);
        if (! $userId) {
            return $this->returnOne('No autenticado.', 401, null);
        }

        $query = Application::query()
            ->with(['person', 'applicationType'])
            ->where('user_id', $userId)
            ->where(function ($q) {
                $q->where(function ($missing) {
                    $missing->doesntHave('person')->doesntHave('requirements');
                })->orWhere(function ($onlyApplicant) {
                    $onlyApplicant->has('person')->doesntHave('requirements');
                });
            });

        $query = $this->withSort($query, 'date', self::DESC);
        $data = $query->paginate(20);
        $this->attachLocation($data->getCollection());

        return $this->returnOne('Solicitudes incompletas obtenidas.', 200, $data);
    }

    /**
     * POST /api/v1/application
     */
    public function store(HttpRequest $httpRequest)
    {
        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'required|date',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'required|integer|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|integer|exists:sibi.adjudications,id',
            'application_type_id'    => 'required|integer|exists:sibi.application_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'required|integer|exists:ambiente.states,id',
            'municipality_id'        => 'required|integer|exists:ambiente.municipalities,id',
            'parish_id'              => 'required|integer|exists:ambiente.parishes,id',
            'sector_id'              => 'required|integer|exists:ambiente.sectors,id',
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
            $kind = (int) ($data['application_type_id'] ?? ApplicationType::URBAN) === ApplicationType::RURAL
                ? 'rural'
                : 'urban';
            $data['id'] = $this->generateApplicationNumber($kind);

            $data['user_id'] = $this->authenticatedSystemUserId($httpRequest);
            if (! $data['user_id']) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('No autenticado.', 401, null);
            } 
           
            $application = Application::create($data);

            ApplicationStatus::record($application->id, 1, 'Solicitud recibida.');

            DB::connection('sibi')->commit();

            $this->attachLocation(collect([$application]));

            return $this->returnOne('Solicitud registrada correctamente.', 201, $application);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/sibi/application/{id}
     */
    public function show(string $applicationId)
    {
        $application = Application::with([
            'person.legalEntity',
            'ctu',
            'adjudication',
            'regularizationType',
            'applicationType',
            'sectorUd',                  
            'neighborhood',
            'statuses.status',
            'applicants.person',
            'applicants.relationship',
        ])->find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $application->load(['inspections.cadastralCode', 'inspections.observedCadastralCode']);
        $this->attachCadastralCode(collect([$application]));
        $this->attachLocation(collect([$application]));

        return $this->returnOne('Solicitud obtenida.', 200, $application);
    }

    /**
     * GET /api/v1/application/{id}/complete
     */
    public function complete(string $applicationId)
    {
        $solicitud = $this->show($applicationId)->getData(true);

        if (($solicitud['code'] ?? null) !== 200) {
            return $this->returnOne(
                $solicitud['message'] ?? 'Solicitud no encontrada.',
                $solicitud['code'] ?? 404,
                $solicitud['data'] ?? null
            );
        }

        $solicitante = app(ApplicantController::class)->showByApplication($applicationId)->getData(true);
        $expediente = app(ExpedientController::class)->show($applicationId)->getData(true);

        return $this->returnOne('Solicitud completa obtenida.', 200, [
            'solicitud'   => $solicitud['data'],
            'solicitante' => ($solicitante['code'] ?? null) === 200 ? $solicitante['data'] : null,
            'expediente'  => ($expediente['code'] ?? null) === 200 ? $expediente['data'] : null,
        ]);
    }

    /**
     * PUT /api/sibi/application/{id}
     */
    public function update(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'sometimes|date',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'sometimes|integer|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|integer|exists:sibi.adjudications,id',
            'application_type_id'    => 'sometimes|integer|exists:sibi.application_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'sometimes|integer|exists:ambiente.states,id',
            'municipality_id'        => 'sometimes|integer|exists:ambiente.municipalities,id',
            'parish_id'              => 'sometimes|integer|exists:ambiente.parishes,id',
            'sector_id'              => 'sometimes|integer|exists:ambiente.sectors,id',
            'neighborhood_id'        => 'nullable|integer|exists:sibi.neighborhoods,id',
            'manzana'                => 'sometimes|string|max:50',
            'sector_text'            => 'nullable|string|max:100',
            'parcela'                => 'sometimes|string|max:50',
            'urb_o_sector'           => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = array_merge($application->only([
            'date', 'ctu_id', 'regularization_type_id', 'adjudication_id',
            'application_type_id', 'notes', 'state_id', 'municipality_id', 'parish_id',
            'sector_id', 'neighborhood_id', 'manzana', 'sector_text', 'parcela', 'urb_o_sector',
        ]), $validator->validated());

        if (! $this->locationIsValid($data['state_id'] ?? null, $data['municipality_id'] ?? null, $data['parish_id'] ?? null)) {
            return $this->returnOne('La ubicación seleccionada no es válida.', 422, null);
        }

        $data = $this->completeSolicitud($data);
        if ($data instanceof \Illuminate\Http\JsonResponse) {
            return $data;
        }

        $application->update($data);

        $fresh = $application->fresh();
        $this->attachLocation(collect([$fresh]));

        return $this->returnOne('Solicitud actualizada correctamente.', 200, $fresh);
    }

    /**
     * DELETE /api/sibi/application/{id}
     */
    public function destroy(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'reason' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $application->deletedByUserId = $this->authenticatedSystemUserId($httpRequest);
            $application->deletionReason = $validator->validated()['reason'] ?? null;
            $application->delete();

            DB::connection('sibi')->commit();

            $deletedAt = Application::withTrashed()->find($applicationId)?->deleted_at;

            return $this->returnOne('Solicitud eliminada correctamente.', 200, [
                'application_id' => $applicationId,
                'deleted_at'     => $deletedAt,
            ]);
        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al eliminar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/sibi/application/deletions/history
     */
    public function deletionHistory(HttpRequest $httpRequest)
    {
        $query = ApplicationDeletionHistory::query()->orderByDesc('deleted_at');

        if ($httpRequest->filled('application_id')) {
            $query->where('application_id', 'ilike', '%' . $httpRequest->application_id . '%');
        }

        $data = $query->paginate($httpRequest->per_page ?? 20);

        return $this->returnOne('Historial de solicitudes eliminadas.', 200, $data);
    }

    /**
     * GET /api/v1/application/{id}/status
     */
    public function showStatus(string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        return $this->returnOne('Estatus de la solicitud obtenido.', 200, $this->statusPayload($application));
    }

    /**
     * GET /api/v1/application/{id}/progress
     */
    public function progress(string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Debe registrar la solicitud antes de continuar.', 404, [
                'solicitud'       => false,
                'solicitante'     => false,
                'expediente'      => false,
                'can_solicitante' => false,
                'can_expediente'  => false,
            ]);
        }

        $solicitud = true;
        $solicitante = $application->hasApplicant();
        $expediente = $application->requirements()->exists();

        return $this->returnOne('Avance del proceso obtenido.', 200, [
            'application_id'  => $application->id,
            'solicitud'       => $solicitud,
            'solicitante'     => $solicitante,
            'expediente'      => $expediente,
            'can_solicitante' => $solicitud,
            'can_expediente'  => $solicitante,
        ]);
    }

    /**
     * POST /api/v1/application/{id}/status
     */
    public function storeStatus(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'status_id'   => 'required|integer|exists:sibi.statuses,id',
            'date'        => 'nullable|date',
            'observation' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $exists = ApplicationStatus::query()
            ->where('application_id', $application->id)
            ->where('status_id', $data['status_id'])
            ->exists();

        if ($exists) {
            return $this->returnOne('La solicitud ya tiene este estatus.', 409, null);
        }

        if (! Status::where('id', $data['status_id'])->where('is_active', true)->exists()) {
            return $this->returnOne('El estatus está inactivo.', 422, null);
        }

        ApplicationStatus::create([
            'application_id' => $application->id,
            'status_id'      => $data['status_id'],
            'date'           => $data['date'] ?? now()->toDateString(),
            'observation'    => $data['observation'] ?? null,
        ]);

        return $this->returnOne('Estatus registrado correctamente.', 201, $this->statusPayload($application));
    }

    /**
     * PUT /api/v1/application/{id}/status
     */
    public function updateStatus(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $current = ApplicationStatus::query()
            ->where('application_id', $application->id)
            ->orderByDesc('date')
            ->orderByDesc('status_id')
            ->first();

        if (! $current) {
            return $this->returnOne('La solicitud no tiene estatus.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'status_id'   => 'sometimes|integer|exists:sibi.statuses,id',
            'date'        => 'sometimes|date',
            'observation' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $newStatusId = $data['status_id'] ?? $current->status_id;
        if ((int) $newStatusId !== (int) $current->status_id && ! Status::where('id', $newStatusId)->where('is_active', true)->exists()) {
            return $this->returnOne('El estatus está inactivo.', 422, null);
        }

        if ((int) $newStatusId !== (int) $current->status_id) {
            $taken = ApplicationStatus::query()
                ->where('application_id', $application->id)
                ->where('status_id', $newStatusId)
                ->exists();

            if ($taken) {
                return $this->returnOne('La solicitud ya tiene este estatus.', 409, null);
            }
        }

        $currentDate = $current->date;
        $currentDate = $currentDate instanceof \DateTimeInterface
            ? $currentDate->format('Y-m-d')
            : $currentDate;

        DB::connection('sibi')->table('application_statuses')
            ->where('application_id', $application->id)
            ->where('status_id', $current->status_id)
            ->update([
                'status_id'   => $newStatusId,
                'date'        => $data['date'] ?? $currentDate,
                'observation' => array_key_exists('observation', $data) ? $data['observation'] : $current->observation,
            ]);

        return $this->returnOne('Estatus actualizado correctamente.', 200, $this->statusPayload($application));
    }

    protected function statusPayload(Application $application): array
    {
        $history = ApplicationStatus::with('status')
            ->where('application_id', $application->id)
            ->orderByDesc('date')
            ->orderByDesc('status_id')
            ->get()
            ->map(function (ApplicationStatus $row) {
                $date = $row->date;

                return [
                    'status_id'   => $row->status_id,
                    'name'        => $row->status?->name,
                    'date'        => $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : $date,
                    'observation' => $row->observation,
                ];
            })
            ->values();

        $current = $history->first();

        return [
            'application_id' => $application->id,
            'status_id'      => $current['status_id'] ?? null,
            'name'           => $current['name'] ?? null,
            'date'           => $current['date'] ?? null,
            'observation'    => $current['observation'] ?? null,
            'history'        => $history,
        ];
    }

    protected function generateApplicationNumber(string $type = 'urban'): string
    {
        $prefixes = [
            'urban' => 'SU',
            'rural' => 'SR',
        ];

        $year   = now()->format('Y');
        $suffix = $prefixes[$type] ?? 'SU';
        $prefix = $year . $suffix;  

        $last = Application::withTrashed()
            ->where('id', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $consecutive = 1;

        if ($last) {
            $num = (int) substr($last->id, strlen($prefix));
            $consecutive = $num + 1;
        }

        return $prefix . str_pad($consecutive, 4, '0', STR_PAD_LEFT);
    }

    protected function completeSolicitud(array $data)
    {
        $sectorUd = SectorUd::where('id', $data['sector_id'] ?? null)
            ->where('parish_id', $data['parish_id'] ?? null)
            ->first();

        if (! $sectorUd) {
            return $this->returnOne('El sector/UD no pertenece a la parroquia seleccionada.', 422, null);
        }

        $ctuIds = Ctu::whereIn(
            'id',
            DB::connection('sibi')->table('ctu_sectors')->where('sector_id', $sectorUd->id)->pluck('ctu_id')
        )->pluck('id');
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

        if ((int) ($data['regularization_type_id'] ?? 0) === RegularizationType::RESIDENCIAL) {
            $data['adjudication_id'] = Adjudication::NO_APLICA;
        } elseif (
            empty($data['adjudication_id'])
            || (int) $data['adjudication_id'] === Adjudication::NO_APLICA
        ) {
            return $this->returnOne('Debe indicar la forma de adjudicación.', 422, null);
        }

        return $data;
    }

    protected function authenticatedSystemUserId(HttpRequest $httpRequest): ?int
    {
        $token = $httpRequest->bearerToken();
        if (! $token || ! str_contains($token, '|')) {
            return null;
        }

        $plain = explode('|', $token, 2)[1] ?? null;
        if (! $plain) {
            return null;
        }

        $tokenData = PersonalAccessToken::where('token', hash('sha256', $plain))->first();

        return $tokenData?->tokenable_id ? (int) $tokenData->tokenable_id : null;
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

    protected function filterByCadastralCode($query, HttpRequest $httpRequest): void
    {
        $columns = [
            'state_code'        => 'state_code',
            'est'               => 'state_code',
            'municipality_code' => 'municipality_code',
            'mun'               => 'municipality_code',
            'parish_code'       => 'parish_code',
            'parr'              => 'parish_code',
            'amb'               => 'amb',
            'sector_code'       => 'sector_code',
            'sec'               => 'sector_code',
            'manz'              => 'manz',
            'par'               => 'par',
            'sbp'               => 'sbp',
            'niv'               => 'niv',
            'und'               => 'und',
        ];

        $filters = [];
        foreach ($columns as $param => $column) {
            if (array_key_exists($column, $filters)) {
                continue;
            }

            $value = $httpRequest->input($param);
            if (! is_string($value) && ! is_numeric($value)) {
                continue;
            }

            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }

            $filters[$column] = $value;
        }

        if ($filters === []) {
            return;
        }

        $matchCode = function ($code) use ($filters) {
            foreach ($filters as $column => $value) {
                $code->where($column, 'ilike', '%' . $value . '%');
            }
        };

        $query->where(function ($outer) use ($matchCode) {
            $outer->whereHas('inspections.cadastralCode', $matchCode)
                ->orWhereHas('inspections.observedCadastralCode', $matchCode);
        });
    }

    protected function attachCadastralCode($collection): void
    {
        $collection->each(function ($application) {
            $code = $application->inspections
                ->sortByDesc('id')
                ->map(fn ($inspection) => $inspection->cadastralCode)
                ->filter()
                ->first();

            $observed = false;
            if (! $code) {
                $code = $application->inspections
                    ->sortByDesc('id')
                    ->map(fn ($inspection) => $inspection->observedCadastralCode)
                    ->filter()
                    ->first();
                $observed = $code !== null;
            }

            $payload = null;
            if ($code) {
                $payload = [
                    'state_code'        => $code->state_code,
                    'municipality_code' => $code->municipality_code,
                    'parr'              => $code->parish_code,
                    'parish_code'       => $code->parish_code,
                    'amb'               => $code->amb,
                    'sector_code'       => $code->sector_code,
                    'manz'              => $code->manz,
                    'par'               => $code->par,
                    'sbp'               => $code->sbp,
                    'niv'               => $code->niv,
                    'und'               => $code->und,
                ];
                if ($observed) {
                    $payload['observed'] = true;
                    $payload['source_application_id'] = $code->source_application_id;
                }
            }

            $application->unsetRelation('inspections');
            $application->setAttribute('cadastral_code', $payload);
        });
    }

    protected function attachLocation($collection): void
    {
        if ($collection->isEmpty()) {
            return;
        }

        $states = State::whereIn('id', $collection->pluck('state_id')->filter()->unique())
            ->get(['id', 'name', 'code'])
            ->keyBy('id');

        $municipalities = Municipality::whereIn('id', $collection->pluck('municipality_id')->filter()->unique())
            ->get(['id', 'name', 'code'])
            ->keyBy('id');

        $parishes = Parish::whereIn('id', $collection->pluck('parish_id')->filter()->unique())
            ->get(['id', 'name', 'code'])
            ->keyBy('id');

        $sectors = SectorUd::whereIn('id', $collection->pluck('sector_id')->filter()->unique())
            ->get(['id', 'code', 'name'])
            ->keyBy('id');

        $ctus = Ctu::whereIn('id', $collection->pluck('ctu_id')->filter()->unique())
            ->get(['id', 'partner_code', 'name'])
            ->keyBy('id');

        $collection->transform(function ($item) use ($states, $municipalities, $parishes, $sectors, $ctus) {
            $state = $states->get($item->state_id);
            $municipality = $municipalities->get($item->municipality_id);
            $parish = $parishes->get($item->parish_id);
            $sector = $sectors->get($item->sector_id);
            $ctu = $ctus->get($item->ctu_id);

            $item->state_name = $state->name ?? null;
            $item->municipality_name = $municipality->name ?? null;
            $item->parish_name = $parish->name ?? null;

            $item->unsetRelation('state');
            $item->unsetRelation('municipality');
            $item->unsetRelation('parish');
            $item->unsetRelation('sectorUd');
            $item->unsetRelation('ctu');

            $item->setAttribute('state', $state ? [
                'id'   => $state->id,
                'code' => $state->code,
                'name' => $state->name,
            ] : null);

            $item->setAttribute('municipality', $municipality ? [
                'id'   => $municipality->id,
                'code' => $municipality->code,
                'name' => $municipality->name,
            ] : null);

            $item->setAttribute('parish', $parish ? [
                'id'   => $parish->id,
                'code' => $parish->code,
                'name' => $parish->name,
            ] : null);

            $item->setAttribute('sector', $sector ? [
                'id'   => $sector->id,
                'code' => $sector->code,
                'name' => $sector->name,
            ] : null);

            $item->setAttribute('ctu', $ctu ? [
                'id'   => $ctu->id,
                'code' => $ctu->partner_code,
                'name' => $ctu->name,
            ] : null);

            $present = array_values(array_filter(
                Application::PRESENTATION_ATTRIBUTES,
                fn ($attribute) => array_key_exists($attribute, $item->getAttributes())
            ));

            if ($present !== []) {
                $item->syncOriginalAttributes($present);
            }

            return $item;
        });
    }

    protected function filterByStatus($query, HttpRequest $httpRequest): void
    {
        $input = $httpRequest->input('status', $httpRequest->input('status_id', $httpRequest->input('current_status_id')));

        if (blank($input) && $input !== 0 && $input !== '0') {
            return;
        }

        $history = $httpRequest->input('status_scope') === 'history';
        $ids = $this->statusIds($input);

        $query->whereExists(function ($rows) use ($input, $history, $ids) {
            $rows->selectRaw('1')
                ->from('application_statuses as current_row')
                ->whereColumn('current_row.application_id', 'application.id');

            if (! $history) {
                $rows->whereRaw('
                    (current_row.date, current_row.status_id) = (
                        select latest.date, latest.status_id
                        from application_statuses as latest
                        where latest.application_id = current_row.application_id
                        order by latest.date desc, latest.status_id desc
                        limit 1
                    )
                ');
            }

            if ($ids !== []) {
                $rows->whereIn('current_row.status_id', $ids);

                return;
            }

            $rows->whereExists(function ($status) use ($input) {
                $status->selectRaw('1')
                    ->from('statuses')
                    ->whereColumn('statuses.id', 'current_row.status_id')
                    ->where('statuses.name', 'ilike', '%' . $input . '%');
            });
        });
    }

    protected function statusIds(mixed $input): array
    {
        $values = is_array($input) ? $input : explode(',', (string) $input);
        $ids = [];

        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value === '' || ! ctype_digit($value) || (int) $value < 1) {
                return [];
            }

            $ids[] = (int) $value;
        }

        return array_values(array_unique($ids));
    }

    protected function attachCurrentStatus($collection): void
    {
        $collection->each(function ($application) {
            $current = $application->currentStatus;

            $application->unsetRelation('currentStatus');
            $application->setAttribute('current_status', $current ? [
                'status_id'   => $current->status_id,
                'name'        => $current->status?->name,
                'date'        => $current->date instanceof \DateTimeInterface
                    ? $current->date->format('Y-m-d')
                    : $current->date,
                'observation' => $current->observation,
            ] : null);
        });
    }
}