<?php

namespace App\Http\Controllers;

use App\Enums\InspectionStatusEnum;
use App\Http\Requests\StoreInspectionRequest;
use App\Http\Requests\UpdateInspectionBasicInfoRequest;
use App\Http\Requests\UpdateInspectionBenefactionsRequest;
use App\Http\Requests\UpdateInspectionBoundariesRequest;
use App\Http\Requests\UpdateInspectionImprovementsRequest;
use App\Http\Requests\UpdateInspectionLandDataRequest;
use App\Http\Requests\UpdateInspectionOperationalDataRequest;
use App\Http\Resources\InspectionResource;
use App\Models\Benefaction;
use App\Models\Boundary;
use App\Models\CadastralCode;
use App\Models\CadastralCodeObservation;
use App\Models\Improvement;
use App\Models\Inspection;
use App\Models\LandData;
use App\Models\Occupant;
use App\Models\OperationalData;
use App\Models\Plot;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationStatus;
use App\Models\Ctu;
use App\Models\Neighborhood;
use App\Models\SectorUd;
use App\Models\PersonalAccessToken;
use App\Models\Coordinator;
use App\Models\Status;
use App\Models\SystemUser;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class InspectionController extends ApiController
{


    protected function ensureEditable(Inspection $inspection, HttpRequest $request)
    {
        if ($inspection->isCulminada() && ! $this->actorIsAdmin($request)) {
            return $this->returnOne(
                'No posee los permisos para realizar esta acción.',
                403, null
            );
        }
        return null;
    }

    
    protected function actorSystemUser(HttpRequest $request): ?SystemUser
    {
        $token = $request->bearerToken();
        if (! $token || ! str_contains($token, '|')) {
            return null;
        }

        $plainToken = explode('|', $token, 2)[1] ?? null;
        if (! $plainToken) {
            return null;
        }

        $tokenData = PersonalAccessToken::where('token', hash('sha256', $plainToken))->first();
        if (! $tokenData) {
            return null;
        }

        return SystemUser::where('id', $tokenData->tokenable_id)
            ->where('status', self::ACTIVE)
            ->first();
    }

    protected function actorIsAdmin(HttpRequest $request): bool
    {
        return $this->actorSystemUser($request)?->hasRole('admin') ?? false;
    }

    protected function applicationIsApproved(string $applicationId): bool
    {
        return ApplicationStatus::where('application_id', $applicationId)
            ->where('status_id', 2)->exists();
    }

   
    protected function fillCadastralLocationCodes(Inspection $inspection, array $code): array
    {
        unset($code['sector_code']);
        $sector = SectorUd::find($code['sector_id'] ?? null);
        $code['sector_code'] = $this->catalogCode($sector);

        $neighborhood = ! empty($code['neighborhood_id'])
            ? Neighborhood::find($code['neighborhood_id'])
            : null;
        $code['neighborhood_code'] = $this->catalogCode($neighborhood);

        $application = Application::find($inspection->application_id);
        $ctu = $application?->ctu_id ? Ctu::find($application->ctu_id) : null;
        $code['ctu_code'] = $ctu?->partner_code ?: $this->catalogCode($ctu);

        return $code;
    }

    protected function catalogCode($model): ?string
    {
        if (! $model) {
            return null;
        }

        $value = $model->code ?? null;
        $value = is_string($value) ? trim($value) : $value;

        return ($value === null || $value === '') ? null : (string) $value;
    }

    protected function findCadastralCodeConflict(array $code, Inspection $inspection): ?array
    {
        $parcel = trim((string) ($code['par'] ?? ''));
        if ($parcel === '') {
            return null;
        }

        $existing = $this->matchingCadastralCodes($code)
            ->whereHas('inspection', function ($inspectionQuery) use ($inspection) {
                $inspectionQuery
                    ->where('application_id', '!=', $inspection->application_id)
                    ->whereHas('application');
            })
            ->first();
        if (! $existing) {
            return null;
        }

        $owner = Inspection::find($existing->inspection_id);

        return [
            'inspection_id'  => $existing->inspection_id,
            'application_id' => $owner?->application_id,
            'cadastral_code' => $existing->fullCode(),
        ];
    }

    protected function matchingCadastralCodes(array $code)
    {
        $query = CadastralCode::query();

        foreach (['amb', 'manz', 'par', 'sbp', 'niv', 'und'] as $field) {
            $value = trim((string) ($code[$field] ?? ''));
            if ($value === '') {
                $query->where(function ($inner) use ($field) {
                    $inner->whereNull($field)->orWhere($field, '');
                });
            } else {
                $query->where($field, $value);
            }
        }

        $sectorId = $code['sector_id'] ?? null;
        if ($sectorId === null || $sectorId === '') {
            $query->whereNull('sector_id');
        } else {
            $query->where('sector_id', $sectorId);
        }

        return $query;
    }

    protected function claimCadastralCodeFromDeletedApplication(Inspection $inspection, array $code): void
    {
        $existing = $this->matchingCadastralCodes($code)
            ->where('inspection_id', '!=', $inspection->id)
            ->whereHas('inspection', function ($inspectionQuery) use ($inspection) {
                $inspectionQuery
                    ->where('application_id', '!=', $inspection->application_id)
                    ->whereHas('application', fn ($application) => $application->onlyTrashed());
            })
            ->first();

        if (! $existing) {
            return;
        }

        CadastralCode::where('inspection_id', $inspection->id)
            ->where('id', '!=', $existing->id)
            ->delete();

        $existing->inspection_id = $inspection->id;
        $existing->save();
    }

    protected function cadastralConflictAlert(array $conflict)
    {
        $other = $conflict['application_id'];

        return $this->returnOne(
            "El código catastral ya pertenece a la solicitud {$other}. Elimínela o deje esta solicitud en observación.",
            409,
            [
                'existing_application_id' => $other,
                'existing_inspection_id'  => $conflict['inspection_id'],
                'cadastral_code'          => $conflict['cadastral_code'],
            ]
        );
    }

    public function observation(UpdateInspectionBasicInfoRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->returnOne('Inspección no encontrada.', 404, null);
        }

        if ($err = $this->ensureEditable($inspection, $req)) {
            return $err;
        }

        $data = $req->validated();
        $data['cadastral_code']['par'] = trim((string) ($data['cadastral_code']['par'] ?? ''));
        $code = $this->fillCadastralLocationCodes($inspection, $data['cadastral_code']);
        $conflict = $this->findCadastralCodeConflict($code, $inspection);
        if ($conflict === null) {
            return $this->returnOne('Ese código catastral no pertenece a otra solicitud.', 404, null);
        }

        $original = CadastralCode::where('inspection_id', $conflict['inspection_id'])->first();
        if (! $original) {
            return $this->returnOne('No se encontró el código catastral de la solicitud que ya lo tiene.', 404, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $note = "Código catastral {$conflict['cadastral_code']} bajo observación: ya pertenece a la solicitud {$conflict['application_id']}.";
            $current = trim((string) $inspection->observations);
            if (! str_contains($current, $note)) {
                $inspection->observations = $current === '' ? $note : $current."\n".$note;
            }
            $inspection->cadastral_observation = true;
            $inspection->save();

            CadastralCodeObservation::updateOrCreate(
                ['inspection_id' => $inspection->id],
                [
                    'application_id'            => $inspection->application_id,
                    'source_application_id'     => $conflict['application_id'],
                    'source_inspection_id'      => $original->inspection_id,
                    'source_cadastral_code_id'  => $original->id,
                    'state_code'                => $original->state_code,
                    'municipality_code'         => $original->municipality_code,
                    'parish_code'               => $original->parish_code,
                    'sector_code'               => $original->sector_code,
                    'ctu_code'                  => $original->ctu_code,
                    'neighborhood_code'         => $original->neighborhood_code,
                    'amb'                       => $original->amb,
                    'manz'                      => $original->manz,
                    'par'                       => $original->par,
                    'sbp'                       => $original->sbp,
                    'niv'                       => $original->niv,
                    'und'                       => $original->und,
                    'sector_id'                 => $original->sector_id,
                    'neighborhood_id'           => $original->neighborhood_id,
                ]
            );

            ApplicationStatus::record(
                (string) $inspection->application_id,
                Status::OBSERVATION,
                mb_substr($note, 0, 255)
            );

            DB::connection('sibi')->commit();

            return $this->returnOne(
                "Esta solicitud quedó en observación. El código se guardó para su revisión y sigue perteneciendo a la solicitud {$conflict['application_id']}.",
                200,
                [
                    'existing_application_id' => $conflict['application_id'],
                    'status_id'               => Status::OBSERVATION,
                    'status'                  => 'Solicitud en observación',
                    'inspection'              => new InspectionResource($this->loadInspection($inspection->id)),
                ]
            );
        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();

            return $this->returnOne('Error al actualizar.', 500, $e->getMessage());
        }
    }

    protected function savePlot(CadastralCode $code, array $data): void
    {
        $fields = [];
        foreach (['urban_zone', 'street', 'house_number'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = is_string($data[$key]) ? trim($data[$key]) : $data[$key];
            $fields[$key] = ($value === '' || $value === null) ? null : $value;
        }

        if ($fields === []) {
            return;
        }

        Plot::updateOrCreate(
            ['cadastral_code_id' => $code->id],
            $fields
        );
    }

    protected function clearCadastralObservation(Inspection $inspection): void
    {
        $lines = preg_split("/\r\n|\n|\r/", (string) $inspection->observations) ?: [];
        $kept = array_values(array_filter(
            $lines,
            fn ($line) => ! str_contains($line, 'bajo observación: ya pertenece a la solicitud')
        ));

        $inspection->observations = $kept === [] ? null : trim(implode("\n", $kept));
        $inspection->cadastral_observation = false;
        CadastralCodeObservation::where('inspection_id', $inspection->id)->delete();
    }

    protected function loadInspection(int $id): ?Inspection
    {
        return Inspection::with([
            'application.person', 'application.ctu', 'cadastralCode.plots', 'observedCadastralCode', 'boundary', 'improvements.occupant.applicant', 'landData',
            'operationalData.technician', 'operationalData.coordinator',
            'benefactions.occupants.person',
        ])->find($id);
    }

   
    protected function resolveOccupant(array $b, ?Applicant $mainApplicant): array
    {
        $type = $b['occupation_type'] ?? null;

        // ---- Propietario: se trae al solicitante ----
        if ($type === 'owner') {
            if (! $mainApplicant) {
                throw new \InvalidArgumentException(
                    'La solicitud no tiene solicitante registrado; no se puede marcar al ocupante como propietario.'
                );
            }

            return [$mainApplicant, [
                'owner_id_type'    => $mainApplicant->cedula_prefix,
                'owner_id_number'  => $mainApplicant->cedula,
                'owner_first_name' => $mainApplicant->first_name,
                'owner_last_name'  => $mainApplicant->last_name,
            ]];
        }

       
        if ($type === null || empty($b['owner_id_type']) || empty($b['owner_id_number'])) {
            return [null, []];
        }

       
        $prefix      = strtoupper($b['owner_id_type']);
        $number      = trim($b['owner_id_number']);
        $cedulaLabel = $prefix . '-' . $number;

        $occupantApplicant = Applicant::query()
            ->where('cedula_prefix', $prefix)
            ->where('cedula', $number)
            ->first();

        if (! $occupantApplicant) {
            if (empty($b['owner_first_name']) || empty($b['owner_last_name'])) {
                throw new \InvalidArgumentException(
                    "El solicitante {$cedulaLabel} no existe. Indique nombre y apellido para registrarlo."
                );
            }

            $extra = array_filter($b['person'] ?? [], fn ($v) => $v !== null && $v !== '');

            $occupantApplicant = Applicant::create(array_merge($extra, [
                'cedula_prefix'  => $prefix,
                'cedula'         => $number,
                'first_name'     => $b['owner_first_name'],
                'last_name'      => $b['owner_last_name'],
                'applicant_type' => $prefix === 'J' ? 'J' : 'N',
                'application_id' => null,
            ]));
            $occupantApplicant->refresh();
        }

        return [$occupantApplicant, [
            'owner_id_type'    => $occupantApplicant->cedula_prefix ?? $prefix,
            'owner_id_number'  => $occupantApplicant->cedula ?? $number,
            'owner_first_name' => $occupantApplicant->first_name,
            'owner_last_name'  => $occupantApplicant->last_name,
        ]];
    }


    protected function resolveImprovementOccupant(array $row, ?Applicant $solicitante): Applicant
    {
        if (($row['occupant_occupation'] ?? null) === Improvement::OWNER) {
            if (! $solicitante) {
                throw new \InvalidArgumentException(
                    'La solicitud no tiene solicitante; no se puede marcar al pisatario como propietario.'
                );
            }

            return $solicitante;
        }

        $applicantId = $row['applicant']['id'] ?? null;
        $payload = array_filter($row['applicant'] ?? [], fn ($value) => $value !== null && $value !== '');
        unset($payload['id']);

        if (! empty($applicantId)) {
            $occupant = Applicant::find($applicantId);
            if (! $occupant) {
                throw new \InvalidArgumentException('El ocupante indicado no existe.');
            }

            if ($payload !== []) {
                $occupant->update($payload);
            }

            return $occupant;
        }

        $prefix = strtoupper((string) ($payload['cedula_prefix'] ?? ''));
        $number = trim((string) ($payload['cedula'] ?? ''));

        if ($prefix === '' || $number === '') {
            throw new \InvalidArgumentException(
                'Indique la cédula del ocupante, o su id si ya está registrado.'
            );
        }

        $occupant = Applicant::query()
            ->where('cedula_prefix', $prefix)
            ->where('cedula', $number)
            ->first();

        if (! $occupant && (empty($payload['first_name']) || empty($payload['last_name']))) {
            throw new \InvalidArgumentException(
                "El ocupante {$prefix}-{$number} no existe. Indique nombre y apellido para registrarlo."
            );
        }

        $payload['cedula_prefix'] = $prefix;
        $payload['cedula'] = $number;
        if (isset($payload['person_type'])) {
            $payload['applicant_type'] = $payload['person_type'];
        } elseif (! $occupant) {
            $payload['applicant_type'] = $prefix === 'J' ? 'J' : 'N';
        }
        unset($payload['person_type']);

        if (! $occupant) {
            $payload['application_id'] = null;
            return Applicant::create($payload);
        }

        $occupant->update($payload);

        return $occupant;
    }

   
    protected function syncImprovementOccupant(Improvement $improvement, Applicant $occupant): void
    {
        Occupant::updateOrCreate(
            ['improvement_id' => $improvement->id],
            ['applicant_id' => $occupant->getKey()]
        );
    }

    
    protected function syncOccupant(Benefaction $benefaction, ?Applicant $occupantApplicant): void
    {
        $query = Occupant::where('benefaction_id', $benefaction->id);

        if (! $occupantApplicant) {
            $query->delete();
            return;
        }

        (clone $query)->where('applicant_id', '!=', $occupantApplicant->getKey())->delete();

        Occupant::firstOrCreate([
            'benefaction_id' => $benefaction->id,
            'applicant_id'   => $occupantApplicant->getKey(),
        ]);
    }

    
    /** GET /sibi/application/{id}/inspections */
    public function indexByApplication(string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) return $this->returnOne('Solicitud no encontrada.', 404, null);

        $inspections = Inspection::with([
                'application.person', 'application.ctu', 'cadastralCode.plots', 'observedCadastralCode', 'boundary', 'improvements.occupant.applicant', 'landData',
                'operationalData.technician', 'operationalData.coordinator',
                'benefactions.occupants.person',
            ])
            ->where('application_id', $applicationId)
            ->orderBy('id')->get();

        return $this->returnOne('Inspecciones obtenidas.', 200,
            InspectionResource::collection($inspections));
    }

    /** GET /sibi/inspections/{id} */
    public function show(int $id)
    {
        $inspection = $this->loadInspection($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);

        return $this->returnOne('Inspección obtenida.', 200,
            new InspectionResource($inspection));
    }

    /**
     * GET /api/v1/inspections/{id}/progress
     * Cada paso exige el anterior: información básica, linderos, bienhechurías, terreno y datos operativos.
     */
    public function progress(int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->returnOne('Debe registrar la inspección antes de continuar.', 404, [
                'inspeccion'            => false,
                'info_basica'           => false,
                'linderos'              => false,
                'bienhechurias'         => false,
                'datos_terreno'         => false,
                'datos_operativos'      => false,
                'can_info_basica'       => false,
                'can_linderos'          => false,
                'can_bienhechurias'     => false,
                'can_datos_terreno'     => false,
                'can_datos_operativos'  => false,
            ]);
        }

        $inspeccion = true;
        $infoBasica = CadastralCode::where('inspection_id', $inspection->id)->exists();
        $linderos = Boundary::where('inspection_id', $inspection->id)->exists();
        $bienhechurias = Improvement::where('inspection_id', $inspection->id)->exists();
        $datosTerreno = LandData::where('inspection_id', $inspection->id)->exists();
        $datosOperativos = OperationalData::where('inspection_id', $inspection->id)->exists();

        return $this->returnOne('Avance de la inspección obtenido.', 200, [
            'inspection_id'         => $inspection->id,
            'application_id'        => $inspection->application_id,
            'inspeccion'            => $inspeccion,
            'info_basica'           => $infoBasica,
            'linderos'              => $linderos,
            'bienhechurias'         => $bienhechurias,
            'datos_terreno'         => $datosTerreno,
            'datos_operativos'      => $datosOperativos,
            'can_info_basica'       => $inspeccion,
            'can_linderos'          => $infoBasica,
            'can_bienhechurias'     => $linderos,
            'can_datos_terreno'     => $bienhechurias,
            'can_datos_operativos'  => $datosTerreno,
        ]);
    }

    /** POST /sibi/application/{id}/inspections */
    public function storeForApplication(StoreInspectionRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) return $this->returnOne('Solicitud no encontrada.', 404, null);

        if (! $this->applicationIsApproved($applicationId)) {
            return $this->returnOne(
                'No se puede registrar una inspección: la solicitud no está en estado "Solicitud Aprobada".',
                422, null);
        }

        $active = Inspection::activeInspectionFor($applicationId);
        if ($active) {
            $data = $httpRequest->validated();
            $active->inspection_date = $data['inspection_date'];
            $active->save();

            return $this->returnOne('Inspección registrada correctamente.', 200,
                new InspectionResource($this->loadInspection($active->id)));
        }

        $data = $httpRequest->validated();
        DB::connection('sibi')->beginTransaction();

        try {
            $inspection = Inspection::create([
                'application_id'  => $applicationId,
                'inspection_date' => $data['inspection_date'],
                'observations'    => $data['observations'] ?? null,
                'start_date'      => $data['start_date'] ?? null,
                'end_date'        => $data['end_date'] ?? null,
                'status'          => $data['status'] ?? InspectionStatusEnum::INICIADA->value,
                'user_id'         => $data['user_id'] ?? auth()->id(),
            ]);

            ApplicationStatus::record($applicationId, 3, 'Inspección iniciada.');

            DB::connection('sibi')->commit();

            return $this->returnOne('Inspección registrada correctamente.', 201,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la inspección.', 500, $e->getMessage());
        }
    }

    /** POST /api/v1/inspections/{id}/basic-info */
    public function storeBasicInfo(UpdateInspectionBasicInfoRequest $req, int $id)
    {
        return $this->saveBasicInfo($req, $id, creating: true);
    }

    /** PUT /api/v1/inspections/{id}/basic-info */
    public function updateBasicInfo(UpdateInspectionBasicInfoRequest $req, int $id)
    {
        return $this->saveBasicInfo($req, $id, creating: false);
    }

    protected function saveBasicInfo(UpdateInspectionBasicInfoRequest $req, int $id, bool $creating)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) {
            return $this->returnOne('Inspección no encontrada.', 404, null);
        }

        if ($err = $this->ensureEditable($inspection, $req)) {
            return $err;
        }

        $exists = CadastralCode::where('inspection_id', $inspection->id)->exists();
        if ($creating && $exists) {
            return $this->returnOne('La información ya está registrada.', 409, null);
        }
        if (! $creating && ! $exists) {
            return $this->returnOne('Debe registrar la información antes de actualizarla.', 422, null);
        }

        $data = $req->validated();
        $data['cadastral_code']['par'] = trim((string) ($data['cadastral_code']['par'] ?? ''));
        $data['cadastral_code'] = $this->fillCadastralLocationCodes($inspection, $data['cadastral_code']);
        $conflict = $this->findCadastralCodeConflict($data['cadastral_code'], $inspection);
        if ($conflict !== null) {
            return $this->cadastralConflictAlert($conflict);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            $this->claimCadastralCodeFromDeletedApplication($inspection, $data['cadastral_code']);
            $cadastralCode = CadastralCode::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $data['cadastral_code']
            );
            $this->savePlot($cadastralCode, $data);
            $this->clearCadastralObservation($inspection);
            $inspection->save();

            DB::connection('sibi')->commit();

            $message = $creating
                ? 'Información básica registrada.'
                : 'Información básica actualizada.';

            return $this->returnOne($message, $creating ? 201 : 200,
                new InspectionResource($this->loadInspection($inspection->id)));
        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();

            return $this->returnOne(
                $creating ? 'Error al registrar.' : 'Error al actualizar.',
                500,
                $e->getMessage()
            );
        }
    }

    /** PUT /sibi/inspections/{id}/boundaries */
    public function updateBoundaries(UpdateInspectionBoundariesRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        if (! CadastralCode::where('inspection_id', $inspection->id)->exists()) {
            return $this->returnOne('Debe registrar la información básica antes de los linderos.', 422, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            Boundary::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $req->validated()
            );

            DB::connection('sibi')->commit();
            return $this->returnOne('Linderos actualizados.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar linderos.', 500, $e->getMessage());
        }
    }

    /** POST /api/v1/inspections/{id}/improvements — después de linderos */
    public function updateImprovements(UpdateInspectionImprovementsRequest $req, int $id)
    {
        $inspection = Inspection::with('application.person')->find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        if (! Boundary::where('inspection_id', $inspection->id)->exists()) {
            return $this->returnOne('Debe registrar los linderos antes de las bienhechurías.', 422, null);
        }

        $rows = $req->validated()['improvements'];
        $solicitante = $inspection->application?->person;

        DB::connection('sibi')->beginTransaction();
        try {
            $idsToKeep = collect($rows)->pluck('id')->filter()->all();
            Improvement::where('inspection_id', $inspection->id)
                ->when($idsToKeep !== [], fn ($q) => $q->whereNotIn('id', $idsToKeep))
                ->delete();

            foreach ($rows as $row) {
                $occupant = $this->resolveImprovementOccupant($row, $solicitante);

                $attrs = collect($row)->except(['id', 'applicant', 'applicant_id'])->all();
                $attrs['inspection_id'] = $inspection->id;
                $attrs['applicant_id'] = $occupant->getKey();

                $improvement = ! empty($row['id'])
                    ? Improvement::where('inspection_id', $inspection->id)->find($row['id'])
                    : null;

                if ($improvement) {
                    $improvement->update($attrs);
                } else {
                    $improvement = Improvement::create($attrs);
                }

                $this->syncImprovementOccupant($improvement, $occupant);
            }

            DB::connection('sibi')->commit();
            return $this->returnOne('Bienhechurías actualizadas.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\InvalidArgumentException $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne($e->getMessage(), 422, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar bienhechurías.', 500, $e->getMessage());
        }
    }

    /** PUT /sibi/inspections/{id}/benefactions */
    public function updateBenefactions(UpdateInspectionBenefactionsRequest $req, int $id)
    {
        $inspection = Inspection::with('application.person')->find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        $benefactions = $req->validated()['benefactions'];
        $applicant    = $inspection->application?->person;

        DB::connection('sibi')->beginTransaction();
        try {
            // Eliminar las que ya no vienen (occupants cae por FK cascade)
            $idsToKeep = collect($benefactions)->pluck('id')->filter()->all();
            Benefaction::where('inspection_id', $inspection->id)
                ->when(! empty($idsToKeep), fn ($q) => $q->whereNotIn('id', $idsToKeep))
                ->delete();

            foreach ($benefactions as $b) {
                [$occupantApplicant, $ownerData] = $this->resolveOccupant($b, $applicant);

                $attrs = array_merge(
                    collect($b)->except(['id', 'person'])->all(),
                    $ownerData,
                    ['inspection_id' => $inspection->id]
                );

                $benefaction = ! empty($b['id'])
                    ? Benefaction::where('inspection_id', $inspection->id)->find($b['id'])
                    : null;

                if ($benefaction) {
                    $benefaction->update($attrs);
                } else {
                    $benefaction = Benefaction::create($attrs);
                }

                $this->syncOccupant($benefaction, $occupantApplicant);
            }

            DB::connection('sibi')->commit();
            return $this->returnOne('Bienhechurías actualizadas.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\InvalidArgumentException $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne($e->getMessage(), 422, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar bienhechurías.', 500, $e->getMessage());
        }
    }

    /** PUT /sibi/inspections/{id}/land-data */
    public function updateLandData(UpdateInspectionLandDataRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        if (! Improvement::where('inspection_id', $inspection->id)->exists()) {
            return $this->returnOne('Debe registrar las bienhechurías antes de los datos del terreno.', 422, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            LandData::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $req->validated()
            );

            DB::connection('sibi')->commit();
            return $this->returnOne('Datos del terreno actualizados.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar terreno.', 500, $e->getMessage());
        }
    }

    
    protected function snapshotStaffNames(array $data): array
    {
        if (! empty($data['technician_id'])) {
            $technician = Technician::find($data['technician_id']);
            $data['technician_name'] = $this->staffDisplayName($technician);
        }

        if (! empty($data['coordinator_id'])) {
            $coordinator = Coordinator::find($data['coordinator_id']);
            $data['coordinator_name'] = $this->staffDisplayName($coordinator);
        }

        return $data;
    }

    
    protected function occupantIdentity(Inspection $inspection): array
    {
        $occupant = Occupant::query()
            ->whereHas('improvement', fn ($query) => $query->where('inspection_id', $inspection->id))
            ->with('applicant')
            ->orderBy('id')
            ->first();

        $applicant = $occupant?->applicant;
        if (! $applicant) {
            throw new \InvalidArgumentException(
                'Debe registrar el ocupante de la bienhechuría antes de los datos operativos.'
            );
        }

        $name = trim(implode(' ', array_filter([
            $applicant->first_name,
            $applicant->last_name,
        ])));

        $cedula = trim((string) $applicant->cedula);

        return [
            'occupant_full_name' => $name !== '' ? $name : null,
            'occupant_id_number' => $cedula !== '' ? $cedula : null,
        ];
    }

    protected function staffDisplayName(Technician|Coordinator|null $staff): ?string
    {
        if (! $staff) {
            return null;
        }

        $user = $staff->user_id ? User::find($staff->user_id) : null;
        $name = trim((string) ($user?->fullname ?: $user?->name ?: $staff->name));

        return $name !== '' ? $name : null;
    }

    /** POST /api/v1/inspections/{id}/operational-data*/
    public function updateOperationalData(UpdateInspectionOperationalDataRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        if (! LandData::where('inspection_id', $inspection->id)->exists()) {
            return $this->returnOne('Debe registrar los datos del terreno antes de los datos operativos.', 422, null);
        }

        $data   = $req->validated();
        $status = InspectionStatusEnum::fromValue($data['status']);
        unset($data['status'], $data['occupant_full_name'], $data['occupant_id_number']);
        $data = $this->snapshotStaffNames($data);

        try {
            $data = array_merge($data, $this->occupantIdentity($inspection));
        } catch (\InvalidArgumentException $e) {
            return $this->returnOne($e->getMessage(), 422, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            OperationalData::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $data
            );

            $inspection->status = $status->value;

            if ($status->isCulminada()) {
                $inspection->end_date = $inspection->end_date ?? now()->toDateString();
                ApplicationStatus::record($inspection->application_id, 4, 'Inspección culminada.');
            } else {
                $inspection->end_date = null;
            }

            $inspection->save();

            DB::connection('sibi')->commit();

            $message = $status->isCulminada()
                ? 'Inspección culminada.'
                : 'Datos operativos actualizados.';

            return $this->returnOne($message, 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar datos operativos.', 500, $e->getMessage());
        }
    }

    /** PUT /sibi/inspections/{id}/culminate */
    public function culminate(HttpRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);

        if ($inspection->isCulminada()) {
            return $this->returnOne('La inspección ya está culminada.', 422, null);
        }

        if (! OperationalData::where('inspection_id', $inspection->id)->exists()) {
            return $this->returnOne('Debe registrar los datos operativos antes de culminar la inspección.', 422, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            $inspection->status   = InspectionStatusEnum::CULMINADA->value;
            $inspection->end_date = $inspection->end_date ?? now()->toDateString();
            $inspection->save();

            ApplicationStatus::record($inspection->application_id, 4, 'Inspección culminada.');

            DB::connection('sibi')->commit();
            return $this->returnOne('Inspección culminada.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al culminar.', 500, $e->getMessage());
        }
    }

    /** DELETE /sibi/inspections/{id} */
    public function destroy(HttpRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);

        if (! $this->actorIsAdmin($req)) {
            return $this->returnOne('No posee los permisos para realizar esta acción.', 403, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            CadastralCode::where('inspection_id', $id)->delete();
            Boundary::where('inspection_id', $id)->delete();
            Improvement::where('inspection_id', $id)->delete();
            LandData::where('inspection_id', $id)->delete();
            OperationalData::where('inspection_id', $id)->delete();

            $benefactionIds = Benefaction::where('inspection_id', $id)->pluck('id');
            if ($benefactionIds->isNotEmpty()) {
                Occupant::whereIn('benefaction_id', $benefactionIds)->delete();
                Benefaction::whereIn('id', $benefactionIds)->delete();
            }

            $inspection->delete();

            DB::connection('sibi')->commit();
            return $this->returnOne('Inspección eliminada.', 200, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al eliminar.', 500, $e->getMessage());
        }
    }
}