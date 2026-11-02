<?php

namespace App\Http\Controllers;

use App\Models\PersonalAccessToken;
use App\Models\Application;
use App\Models\ApplicationStatus;
use App\Models\Requirement;
use App\Models\Status;
use App\Models\SystemUser;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class ExpedientController extends ApiController
{
    /**
     * GET /api/v1/requirements
     * Filtros: ?person_type=N|J|T &only_required=1 &only_active=1 &application_id=XXX
     */
    public function indexRequirements(HttpRequest $http)
    {
        try {
            $query = Requirement::query();

            if ($http->filled('person_type')) {
                $query->forPersonType($http->input('person_type'));
            }

            if ($http->boolean('only_required')) {
                $query->required();
            }

            if ($http->boolean('only_active')) {
                $query->active();
            }

            $requirements = $query->orderBy('id')->get();

            $compliedIds = collect([]);
            if ($http->filled('application_id')) {
                $application = Application::find($http->input('application_id'));
                if ($application) {
                    $compliedIds = $application->requirements()->pluck('requirements.id');
                }
            }

            $data = $requirements->map(function ($r) use ($compliedIds) {
                return [
                    'id'               => $r->id,
                    'description'      => $r->description,
                    'person_type'      => $r->person_type,
                    'person_label'     => $r->person_type_label,
                    'is_required'      => $r->is_required,
                    'is_required_bool' => $r->is_required_bool,
                    'is_active'        => (bool) $r->is_active,
                    'is_checked'       => $compliedIds->contains($r->id), // True si está consignado
                ];
            });

            return $this->returnOne('Requisitos obtenidos correctamente.', 200, $data);

        } catch (\Throwable $e) {
            return $this->returnOne('Error al obtener los requisitos.', 500, $e->getMessage());
        }
    }

    /**
     * POST /api/v1/expedients/{id}
     */
    public function store(HttpRequest $http, string $applicationId)
    {
        try {
            $application = Application::findOrFail($applicationId);

            if (!$application->hasApplicant()) {
                return $this->returnOne('No se puede crear expediente sin solicitante.', 422, null);
            }

            $this->syncMarkedRequirements($application, $http->input('requirements', []), $this->markerUserId($http));
            $this->evaluateStatus($application);
            $application->refresh();

            $data = [
                'application_id' => $application->id,
                'status'         => $application->currentStatus?->status?->name,
                'can_approve'    => $application->hasAllMandatoryRequirements(),
                'requirements'   => $this->getAllRequirementsStatus($application), // <-- TODOS LOS REQUISITOS
            ];

            return $this->returnOne('Expediente creado correctamente.', 201, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error al crear el expediente.', 500, $e->getMessage());
        }
    }

    /**
     * PUT /api/v1/expedients/{id}/requirements
     */
    public function updateRequirements(HttpRequest $http, string $applicationId)
    {
        try {
            $application = Application::findOrFail($applicationId);

            $this->syncMarkedRequirements($application, $http->input('requirements', []), $this->markerUserId($http));

            $before = $application->currentStatus?->status?->name;
            $this->evaluateStatus($application);
            $application->refresh();
            $after = $application->currentStatus?->status?->name;

            $data = [
                'application_id' => $application->id,
                'status_before'  => $before,
                'status'         => $after,
                'status_changed' => $before !== $after,
                'is_approved'    => $application->currentStatus?->status_id === Status::APPROVED,
                'can_approve'    => $application->hasAllMandatoryRequirements(),
                'requirements'   => $this->getAllRequirementsStatus($application), // <-- TODOS LOS REQUISITOS
            ];

            return $this->returnOne('Requisitos actualizados.', 200, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error al actualizar requisitos.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/v1/expedients/{id}
     */
    public function show(string $applicationId)
    {
        try {
            $application = Application::findOrFail($applicationId);

            $data = [
                'application_id' => $application->id,
                'can_approve'    => $application->hasAllMandatoryRequirements(),
                'requirements'   => $this->getAllRequirementsStatus($application), // <-- TODOS LOS REQUISITOS
            ];

            return $this->returnOne('Requisitos obtenidos.', 200, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error al verificar requisitos.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/v1/expedients/{id}/status
     */
    public function status(string $applicationId)
    {
        try {
            $application = Application::with(['requirements', 'currentStatus.status'])
                ->findOrFail($applicationId);

            $currentId   = $application->currentStatus?->status_id;
            $currentName = $application->currentStatus?->status?->name ?? 'Sin estatus';

            $data = [
                'application_id' => $application->id,
                'status_id'      => $currentId,
                'status'         => $currentName,
                'is_received'    => $currentId === Status::RECEIVED,
                'is_approved'    => $currentId === Status::APPROVED,
                'can_approve'    => $application->hasAllMandatoryRequirements(),
                'requirements'   => $this->getAllRequirementsStatus($application), // <-- TODOS LOS REQUISITOS
            ];

            return $this->returnOne('Estatus del expediente obtenido.', 200, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error al obtener el estatus.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/v1/expedients/{id}/debug
     */
    public function debug(string $applicationId)
    {
        try {
            $application = Application::findOrFail($applicationId);
            $application->load('requirements');

            $mandatory = $application->mandatoryRequirementIds();
            $complied  = $application->compliedRequirementIds();

            $data = [
                'person_type'         => $application->applicantPersonType(),
                'current_status_id'   => $application->currentStatus?->status_id,
                'current_status_name' => $application->currentStatus?->status?->name,
                'mandatory_ids'       => $mandatory->values(),
                'complied_ids'        => $complied->values(),
                'missing_ids'         => $mandatory->diff($complied)->values(),
                'has_all_mandatory'   => $application->hasAllMandatoryRequirements(),
                'rows_in_pivot'       => DB::connection('sibi')->table('application_expedients')
                                            ->where('application_id', $applicationId)
                                            ->orderBy('requirement_id')
                                            ->get(['requirement_id', 'application_id', 'user_id']),
            ];

            return $this->returnOne('Debug del expediente obtenido.', 200, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error en el debug.', 500, $e->getMessage());
        }
    }

    /**
     * POST /api/v1/expedients/{id}/approve
     */
    public function approve(string $applicationId)
    {
        try {
            $application = Application::with('requirements')->findOrFail($applicationId);

            if (!$application->hasAllMandatoryRequirements()) {
                $missing = $application->missingMandatoryRequirements()->map(fn ($r) => [
                    'id'          => $r->id,
                    'description' => $r->description,
                    'person_type' => $r->person_type,
                ]);
                
                return $this->returnOne('Faltan requisitos indispensables para aprobar la solicitud.', 422, ['missing' => $missing]);
            }

            $this->approveApplication($application);

            $data = [
                'application_id' => $application->id,
                'status'         => Status::approved()->name,
            ];

            return $this->returnOne('Solicitud aprobada correctamente.', 200, $data);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        } catch (\Throwable $e) {
            return $this->returnOne('Error al aprobar la solicitud.', 500, $e->getMessage());
        }
    }

    /* ============================================================
     |  LÓGICA INTERNA
     ============================================================ */

    /**
     * Devuelve todos los requisitos aplicables al tipo de persona de la solicitud,
     * indicando con `is_checked` si fueron consignados o no.
     */
    protected function getAllRequirementsStatus(Application $application)
    {
        $personType = $application->applicantPersonType(); // 'N' o 'J'
        
        // Buscamos todos los requisitos que aplican para este tipo de persona
        $allRequirements = Requirement::forPersonType($personType)
            ->orderBy('id')
            ->get();

        // Obtenemos los IDs de los requisitos que ya están en el pivote
        $compliedIds = $application->requirements()->pluck('requirements.id');

        return $allRequirements->map(function ($r) use ($compliedIds) {
            return [
                'id'               => $r->id,
                'description'      => $r->description,
                'is_required'      => $r->is_required,
                'is_required_bool' => $r->is_required_bool,
                'is_active'        => (bool) $r->is_active,
                'is_checked'       => $compliedIds->contains($r->id), // True si se consignó
            ];
        });
    }

    protected function evaluateStatus(Application $application): void
    {
        $application->load('requirements');
        $currentId = $application->currentStatus?->status_id;

        if ($currentId !== null && $currentId > Status::APPROVED) return;

        $received = Status::received();
        $approved = Status::approved();
        if (!$received || !$approved) return;

        if ($application->hasAllMandatoryRequirements()) {
            if ($currentId !== Status::APPROVED) {
                $this->approveApplication($application);
            }
            return;
        }

        if ($currentId !== Status::RECEIVED) {
            ApplicationStatus::where('application_id', $application->id)
                ->where('status_id', Status::APPROVED)
                ->delete();

            ApplicationStatus::record(
                $application->id,
                Status::RECEIVED,
                'Solicitud en revisión de requisitos.'
            );
        }
    }

    protected function approveApplication(Application $application): void
    {
        $approved = Status::approved();
        if (!$approved) return;

        DB::connection('sibi')->transaction(function () use ($application) {
            ApplicationStatus::record(
                $application->id,
                Status::APPROVED,
                'Solicitud aprobada tras verificación de requisitos indispensables.'
            );
        });
    }

    protected function markerUserId(HttpRequest $http): ?int
    {
        $token = $http->bearerToken();
        if (! $token || ! str_contains($token, '|')) return null;

        $tokenData = PersonalAccessToken::where('token', hash('sha256', explode('|', $token, 2)[1]))->first();
        if (! $tokenData) return null;

        return SystemUser::find($tokenData->tokenable_id)?->user_id;
    }

    protected function syncMarkedRequirements(Application $application, array $input, ?int $userId): void
    {
        $existing = $application->requirements()->get()->keyBy('id');
        $attach = [];
        $detach = [];

        foreach ($input as $item) {
            if (is_array($item)) {
                $id = (int) $item['requirement_id'];
                $checked = (bool) ($item['checked'] ?? false);
            } else {
                $id = (int) $item;
                $checked = false;
            }

            $previous = $existing->get($id);

            if ($checked) {
                $attach[$id] = [
                    'user_id' => $previous?->pivot?->user_id ?: $userId,
                ];
            } elseif ($previous) {
                $detach[] = $id;
            }
        }

        if ($attach !== []) $application->requirements()->syncWithoutDetaching($attach);
        if ($detach !== []) $application->requirements()->detach($detach);
    }
}