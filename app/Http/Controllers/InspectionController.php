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
use App\Models\Request as Solicitud;
use App\Models\RequestStatus;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class InspectionController extends ApiController
{
    /* ============================================================
     |  HELPERS
     ============================================================ */

    protected function ensureEditable(Inspection $inspection, $user)
    {
        if ($inspection->isCulminada() && ! $this->userHasRole($user, 'admin')) {
            return $this->returnOne(
                'Solo un administrador puede modificar una inspección culminada.',
                403, null
            );
        }
        return null;
    }

    protected function requestIsApproved(string $requestNumber): bool
    {
        return RequestStatus::where('request_number', $requestNumber)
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
            'request_number' => $inspection?->request_number,
            'cadastral_code' => $existing->fullCode(),
        ];
    }

    protected function userHasRole($user, string $role): bool
    {
        if (! $user) return false;
        if (method_exists($user, 'hasRole')) return $user->hasRole($role);
        if (isset($user->role)) return $user->role === $role;
        return false;
    }

    protected function loadInspection(int $id): ?Inspection
    {
        return Inspection::with([
            'request', 'cadastralCode', 'boundary', 'landData',
            'operationalData.technician', 'operationalData.coordinator',
            'benefactions.occupants.person',
        ])->find($id);
    }

    /* ============================================================
     |  ENDPOINTS
     ============================================================ */

    /** GET /sibi/requests/{request_number}/inspections */
    public function indexByRequest(string $requestNumber)
    {
        $request = Solicitud::find($requestNumber);
        if (! $request) return $this->returnOne('Solicitud no encontrada.', 404, null);

        $inspections = Inspection::with([
                'cadastralCode', 'boundary', 'landData',
                'operationalData.technician', 'operationalData.coordinator',
                'benefactions.occupants.person',
            ])
            ->where('request_number', $requestNumber)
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

    /** POST /sibi/requests/{request_number}/inspections */
    public function storeForRequest(StoreInspectionRequest $httpRequest, string $requestNumber)
    {
        $request = Solicitud::find($requestNumber);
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
                'request_number'  => $requestNumber,
                'inspection_date' => $data['inspection_date'],
                'observations'    => $data['observations'] ?? null,
                'start_date'      => $data['start_date'] ?? null,
                'end_date'        => $data['end_date'] ?? null,
                'status'          => $data['status'] ?? InspectionStatusEnum::INICIADA->value,
                'user_id'         => $data['user_id'] ?? auth()->id(),
            ]);

            RequestStatus::record($requestNumber, 3, 'Inspección iniciada.');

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

        if ($err = $this->ensureEditable($inspection, $req->user())) return $err;

        $data = $req->validated();
        $conflict = $this->findCadastralCodeConflict($data['cadastral_code'], $inspection->id);
        if ($conflict !== null) {
            return $this->returnOne(
                "El código catastral ya está registrado en la solicitud {$conflict['request_number']} (inspección #{$conflict['inspection_id']}).",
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
        if ($err = $this->ensureEditable($inspection, $req->user())) return $err;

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
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req->user())) return $err;

        $benefactions = $req->validated()['benefactions'];

        DB::connection('sibi')->beginTransaction();
        try {
            // Eliminar las que ya no vienen
            $idsToKeep = collect($benefactions)->pluck('id')->filter()->all();
            Benefaction::where('inspection_id', $inspection->id)
                ->when(! empty($idsToKeep), fn ($q) => $q->whereNotIn('id', $idsToKeep))
                ->delete();

            foreach ($benefactions as $b) {
                Benefaction::updateOrCreate(
                    ['id' => $b['id'] ?? null, 'inspection_id' => $inspection->id],
                    array_merge($b, ['inspection_id' => $inspection->id])
                );
            }

            DB::connection('sibi')->commit();
            return $this->returnOne('Bienhechurías actualizadas.', 200,
                new InspectionResource($this->loadInspection($inspection->id)));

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
        if ($err = $this->ensureEditable($inspection, $req->user())) return $err;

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

    /** PUT /sibi/inspections/{id}/operational-data */
    public function updateOperationalData(UpdateInspectionOperationalDataRequest $req, int $id)
    {
        $inspection = Inspection::find($id);
        if (! $inspection) return $this->returnOne('Inspección no encontrada.', 404, null);
        if ($err = $this->ensureEditable($inspection, $req->user())) return $err;

        DB::connection('sibi')->beginTransaction();
        try {
            OperationalData::updateOrCreate(
                ['inspection_id' => $inspection->id],
                $req->validated()
            );

            DB::connection('sibi')->commit();
            return $this->returnOne('Datos operativos actualizados.', 200,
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

            RequestStatus::record($inspection->request_number, 4, 'Inspección culminada.');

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

        if (! $this->userHasRole($req->user(), 'admin')) {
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