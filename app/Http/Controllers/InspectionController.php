<?php

namespace App\Http\Controllers;

use App\Enums\InspectionStatusEnum;
use App\Http\Requests\StoreInspectionRequest;
use App\Http\Requests\UpdateInspectionBasicInfoRequest;
use App\Http\Requests\UpdateInspectionBenefactionsRequest;
use App\Http\Requests\UpdateInspectionBoundariesRequest;
use App\Http\Requests\UpdateInspectionLandDataRequest;
use App\Http\Requests\UpdateInspectionOperationalDataRequest;
use App\Http\Resources\InspectionResource;
use App\Models\Benefaction;
use App\Models\Boundary;
use App\Models\CadastralCode;
use App\Models\Inspection;
use App\Models\LandData;
use App\Models\Occupant;
use App\Models\OperationalData;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\ApplicationStatus;
use App\Models\PersonalAccessToken;
use App\Models\SystemUser;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class InspectionController extends ApiController
{
    /* ============================================================
     |  HELPERS
     ============================================================ */

    protected function ensureEditable(Inspection $inspection, HttpRequest $request)
    {
        if ($inspection->isCulminada() && ! $this->actorIsAdmin($request)) {
            return $this->returnOne(
                'Solo un administrador puede modificar una inspección culminada.',
                403, null
            );
        }
        return null;
    }

    /** El rol admin está en SystemUser, no en $request->user(). */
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

    protected function requestIsApproved(string $requestNumber): bool
    {
        return ApplicationStatus::where('application_id', $requestNumber)
            ->where('status_id', 2)->exists();
    }

    protected function findCadastralCodeConflict(array $code, ?int $excludeInspectionId = null): ?array
    {
        $query = CadastralCode::query()
            ->where('state_code',        $code['state_code'] ?? null)
            ->where('municipality_code', $code['municipality_code'] ?? null)
            ->where('parish_code',       $code['parish_code'] ?? null)
            ->where('sector_code',       $code['sector_code'] ?? null)
            ->where('amb',  $code['amb']  ?? null)
            ->where('manz', $code['manz'] ?? null)
            ->where('par',  $code['par']  ?? null)
            ->where('sbp',  $code['sbp']  ?? null)
            ->where('niv',  $code['niv']  ?? null)
            ->where('und',  $code['und']  ?? null);

        if ($excludeInspectionId !== null) {
            $query->where('inspection_id', '!=', $excludeInspectionId);
        }

        $existing = $query->first();
        if (! $existing) return null;

        $inspection = Inspection::find($existing->inspection_id);

        return [
            'inspection_id'  => $existing->inspection_id,
            'application_id' => $inspection?->application_id,
            'cadastral_code' => $existing->fullCode(),
        ];
    }

    protected function loadInspection(int $id): ?Inspection
    {
        return Inspection::with([
            'request.person', 'cadastralCode', 'boundary', 'landData',
            'operationalData.technician', 'operationalData.coordinator',
            'benefactions.occupants.person',
        ])->find($id);
    }

    /**
     * Resuelve la persona ocupante de una bienhechuría según el tipo de ocupación
     * y devuelve los datos `owner_*` que deben guardarse en la bienhechuría.
     *
     *  - owner  → el solicitante de la solicitud (datos tomados de `applicants`).
     *  - otros  → se busca por cédula en `applicants`; si no existe se crea.
     *  - sin tipo / sin cédula → no se vincula solicitante.
     *
     * @return array{0: ?Applicant, 1: array}
     * @throws \InvalidArgumentException con mensaje para el usuario (422)
     */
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
                'owner_id_type'    => $mainApplicant->tax_id_prefix,
                'owner_id_number'  => $mainApplicant->tax_id,
                'owner_first_name' => $mainApplicant->first_name,
                'owner_last_name'  => $mainApplicant->last_name,
            ]];
        }

        // ---- Sin tipo o sin cédula: no se vincula persona ----
        if ($type === null || empty($b['owner_id_type']) || empty($b['owner_id_number'])) {
            return [null, []];
        }

        // ---- No propietario / arrendada / al cuido / otra: buscar o crear en `applicants` ----
        $prefix      = strtoupper($b['owner_id_type']);
        $number      = trim($b['owner_id_number']);
        $applicantId = $prefix . '-' . $number;

        $occupantApplicant = Applicant::find($applicantId);

        if (! $occupantApplicant) {
            if (empty($b['owner_first_name']) || empty($b['owner_last_name'])) {
                throw new \InvalidArgumentException(
                    "El solicitante {$applicantId} no existe. Indique nombre y apellido para registrarlo."
                );
            }

            $extra = array_filter($b['person'] ?? [], fn ($v) => $v !== null && $v !== '');

            $occupantApplicant = Applicant::create(array_merge($extra, [
                'person_id'      => $applicantId,
                'tax_id_prefix'  => $prefix,
                'tax_id'         => $number,
                'first_name'     => $b['owner_first_name'],
                'last_name'      => $b['owner_last_name'],
                'person_type'    => $prefix === 'J' ? 'J' : 'N',
                'application_id' => null,
            ]));
        }

        return [$occupantApplicant, [
            'owner_id_type'    => $occupantApplicant->tax_id_prefix ?? $prefix,
            'owner_id_number'  => $occupantApplicant->tax_id ?? $number,
            'owner_first_name' => $occupantApplicant->first_name,
            'owner_last_name'  => $occupantApplicant->last_name,
        ]];
    }

    /** Deja a `$occupantApplicant` como único ocupante de la bienhechuría (o ninguno si es null). */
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
            'person_id'      => $occupantApplicant->person_id,
        ]);
    }

    /* ============================================================
     |  ENDPOINTS
     ============================================================ */

    /** GET /sibi/application/{id}/inspections */
    public function indexByRequest(string $requestNumber)
    {
        $request = Application::find($requestNumber);
        if (! $request) return $this->returnOne('Solicitud no encontrada.', 404, null);

        $inspections = Inspection::with([
                'request.person', 'cadastralCode', 'boundary', 'landData',
                'operationalData.technician', 'operationalData.coordinator',
                'benefactions.occupants.person',
            ])
            ->where('application_id', $requestNumber)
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

    /** POST /sibi/application/{id}/inspections */
    public function storeForRequest(StoreInspectionRequest $httpRequest, string $requestNumber)
    {
        $request = Application::find($requestNumber);
        if (! $request) return $this->returnOne('Solicitud no encontrada.', 404, null);

        if (! $this->requestIsApproved($requestNumber)) {
            return $this->returnOne(
                'No se puede registrar una inspección: la solicitud no está en estado "Solicitud Aprobada".',
                422, null);
        }

        $active = Inspection::activeInspectionFor($requestNumber);
        if ($active) {
            return $this->returnOne(
                "Debe culminar la inspección #{$active->id} antes de crear una nueva.",
                422, ['active_inspection_id' => $active->id]);
        }

        $data = $httpRequest->validated();
        DB::connection('sibi')->beginTransaction();

        try {
            $inspection = Inspection::create([
                'application_id'  => $requestNumber,
                'inspection_date' => $data['inspection_date'],
                'observations'    => $data['observations'] ?? null,
                'start_date'      => $data['start_date'] ?? null,
                'end_date'        => $data['end_date'] ?? null,
                'status'          => $data['status'] ?? InspectionStatusEnum::INICIADA->value,
                'user_id'         => $data['user_id'] ?? auth()->id(),
            ]);

            ApplicationStatus::record($requestNumber, 3, 'Inspección iniciada.');

            DB::connection('sibi')->commit();

            return $this->returnOne('Inspección registrada correctamente.', 201,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la inspección.', 500, $e->getMessage());
        }
    }

    /** PUT /sibi/inspections/{id}/basic-info */
    public function updateBasicInfo(UpdateInspectionBasicInfoRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);

        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        $data = $req->validated();
        $conflict = $this->findCadastralCodeConflict($data['cadastral_code'], $inspection->id);
        if ($conflict !== null) {
            return $this->returnOne(
                "El código catastral ya está registrado en la solicitud {$conflict['application_id']} (inspección #{$conflict['inspection_id']}).",
                422, $conflict);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            CadastralCode::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $data['cadastral_code']
            );

            DB::connection('sibi')->commit();
            return $this->returnOne('Información básica actualizada.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar.', 500, $e->getMessage());
        }
    }

    /** PUT /sibi/inspections/{id}/boundaries */
    public function updateBoundaries(UpdateInspectionBoundariesRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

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

    /** PUT /sibi/inspections/{id}/benefactions */
    public function updateBenefactions(UpdateInspectionBenefactionsRequest $req, int $id)
    {
        $inspection = Inspection::with('request.person')->find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        $benefactions = $req->validated()['benefactions'];
        $applicant    = $inspection->request?->person;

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

    /** POST /api/v1/inspections/{id}/operational-data — el estado lo elige el usuario */
    public function updateOperationalData(UpdateInspectionOperationalDataRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req)) return $err;

        $data   = $req->validated();
        $status = InspectionStatusEnum::fromValue($data['status']);
        unset($data['status']);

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
            return $this->returnOne('Solo un administrador puede eliminar inspecciones.', 403, null);
        }

        DB::connection('sibi')->beginTransaction();
        try {
            CadastralCode::where('inspection_id', $id)->delete();
            Boundary::where('inspection_id', $id)->delete();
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