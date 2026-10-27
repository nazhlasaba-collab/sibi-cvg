<?php

namespace App\Http\Controllers;

use App\Models\Application;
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
            ->with(['person', 'applicationType', 'adjudication', 'regularizationType']);

       
        $applicationId = $httpRequest->input('application_id', $httpRequest->input('id'));
        if (filled($applicationId)) {
            $query->where('id', 'ilike', '%' . $applicationId . '%');
        }

        if ($httpRequest->filled('person_id')) {
            $personId = $httpRequest->person_id;
            $query->where(function ($q) use ($personId) {
                $q->whereHas('person', function ($person) use ($personId) {
                    $person->where('applicant_id', 'ilike', '%' . $personId . '%');
                })->orWhereHas('applicants', function ($adjudicator) use ($personId) {
                    $adjudicator->where('applicant_id', 'ilike', '%' . $personId . '%');
                });
            });
        }

       
        if ($httpRequest->filled('cedula')) {
            $query->whereHas('person', function ($q) use ($httpRequest) {
                $q->where('tax_id', 'like', '%' . $httpRequest->cedula . '%');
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

        $query = $this->withSort($query, 'date', self::DESC);

        
        $data = $query->paginate(20);

        $this->attachLocation($data->getCollection());

        return $this->returnOne('Solicitudes obtenidas.', 200, $data);
    }


    /**
     * GET /api/v1/application/incomplete
     * Solicitudes del usuario sin expediente: sin solicitante, o solo con solicitante.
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
            $data['id'] = $this->generateRequestNumber($kind);

            $data['user_id'] = $this->authenticatedSystemUserId($httpRequest);
            if (! $data['user_id']) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('No autenticado.', 401, null);
            } 
           
        $request= Application::create($data);

            ApplicationStatus::record($request->id, 1, 'Solicitud recibida.');

            DB::connection('sibi')->commit();

            $this->attachLocation(collect([$request]));

            return $this->returnOne('Solicitud registrada correctamente.', 201, $request);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/sibi/application/{id}
     */
    public function show(string $requestNumber)
    {
        $request = Application::with([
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
        ])->find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $this->attachLocation(collect([$request]));

        return $this->returnOne('Solicitud obtenida.', 200, $request);
    }

    /**
     * PUT /api/sibi/application/{id}
     */
    public function update(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Application::find($requestNumber);

        if (! $request) {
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

        $data = array_merge($request->only([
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

        $request->update($data);

        $fresh = $request->fresh();
        $this->attachLocation(collect([$fresh]));

        return $this->returnOne('Solicitud actualizada correctamente.', 200, $fresh);
    }

    public function destroy(string $requestNumber)
    {
        return $this->returnOne('Las solicitudes no pueden eliminarse.', 403, null);
    }

    protected function generateRequestNumber(string $type = 'urban'): string
    {
        $prefixes = [
            'urban' => 'SU',
            'rural' => 'SR',
        ];

        $year   = now()->format('Y');
        $suffix = $prefixes[$type] ?? 'SU';
        $prefix = $year . $suffix;  

        $last = Application::where('id', 'like', "{$prefix}%")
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

    protected function authenticatedSystemUserId(HttpRequest $request): ?int
    {
        $token = $request->bearerToken();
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