<?php

namespace App\Http\Controllers;

use App\Models\PersonalAccessToken;
use App\Models\Application;
use App\Models\ApplicationStatus;
use App\Models\Requirement;
use App\Models\Status;
use App\Models\SystemUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;

class ExpedientController extends Controller
{
    /**
     * GET /api/sibi/requirements
     * Filtros: ?person_type=N|J|T  &only_required=1
     */
    public function indexRequirements(HttpRequest $http): JsonResponse
    {
        $query = Requirement::query();

        if ($http->filled('person_type')) {
            $query->forPersonType($http->input('person_type'));
        }

        if ($http->boolean('only_required')) {
            $query->required();
        }

        return response()->json(
            $query->orderBy('id')->get()->map(fn ($r) => [
                'id'               => $r->id,
                'description'      => $r->description,
                'person_type'      => $r->person_type,
                'person_label'     => $r->person_type_label,
                'is_required'      => $r->is_required,
                'is_required_bool' => $r->is_required_bool,
                'is_active'        => $r->is_active,
            ])
        );
    }

    /**
     * POST /api/sibi/expedients/{id}
     * Crea el expediente. Solo guarda los requisitos marcados,
     * con el usuario que los consignó, y reevalúa el estatus.
     */
    public function store(HttpRequest $http, string $requestNumber): JsonResponse
    {
        $request = Application::findOrFail($requestNumber);

        if (!$request->hasApplicant()) {
            return response()->json([
                'error' => 'No se puede crear expediente sin solicitante.',
            ], 422);
        }

        $this->syncMarkedRequirements($request, $http->input('requirements', []), $this->markerUserId($http));

        // 3) Reevaluar estatus
        $this->evaluateStatus($request);

        $request->refresh();

        return response()->json([
            'message'        => 'Expediente creado correctamente.',
            'application_id' => $request->id,
            'status'         => $request->currentStatus?->status?->name,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
            'requirements'   => $this->markedRequirements($request),
        ], 201);
    }

    /**
     * PUT /api/sibi/expedients/{id}/requirements
     * Actualiza los requisitos marcados/desmarcados.
     * Crea los que falten en el pivote y reevalúa el estatus.
     */
    public function updateRequirements(HttpRequest $http, string $requestNumber): JsonResponse
    {
        $request = Application::findOrFail($requestNumber);

        $this->syncMarkedRequirements($request, $http->input('requirements', []), $this->markerUserId($http));

        $before = $request->currentStatus?->status?->name;

        // Reevaluar estatus (Recibida ↔ Aprobada)
        $this->evaluateStatus($request);

        $request->refresh();

        $after = $request->currentStatus?->status?->name;

        return response()->json([
            'message'        => 'Requisitos actualizados.',
            'application_id' => $request->id,
            'status_before'  => $before,
            'status'         => $after,
            'status_changed' => $before !== $after,
            'is_approved'    => $request->currentStatus?->status_id === Status::APPROVED,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
            'requirements'   => $this->markedRequirements($request),
        ]);
    }

    /**
     * GET /api/sibi/expedients/{id}/missing
     */
    public function missing(string $requestNumber): JsonResponse
    {
        $request = Application::findOrFail($requestNumber);

        return response()->json([
            'application_id' => $request->id,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
        ]);
    }

    /**
     * GET /api/sibi/expedients/{id}/status
     * Devuelve el estatus actual y los requisitos faltantes.
     */
    public function status(string $requestNumber): JsonResponse
    {
        $request = Application::with(['requirements', 'currentStatus.status'])
            ->findOrFail($requestNumber);

        $currentId   = $request->currentStatus?->status_id;
        $currentName = $request->currentStatus?->status?->name ?? 'Sin estatus';

        return response()->json([
            'application_id' => $request->id,
            'status_id'      => $currentId,
            'status'         => $currentName,
            'is_received'    => $currentId === Status::RECEIVED,
            'is_approved'    => $currentId === Status::APPROVED,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
        ]);
    }

    /**
     * GET /api/sibi/expedients/{id}/debug
     * Endpoint temporal para ver por qué no se aprueba.
     */
    public function debug(string $requestNumber): JsonResponse
    {
        $request = Application::findOrFail($requestNumber);
        $request->load('requirements');

        $mandatory = $request->mandatoryRequirementIds();
        $complied  = $request->compliedRequirementIds();

        return response()->json([
            'person_type'         => $request->applicantPersonType(),
            'current_status_id'   => $request->currentStatus?->status_id,
            'current_status_name' => $request->currentStatus?->status?->name,
            'mandatory_ids'       => $mandatory->values(),
            'complied_ids'        => $complied->values(),
            'missing_ids'         => $mandatory->diff($complied)->values(),
            'has_all_mandatory'   => $request->hasAllMandatoryRequirements(),
            'rows_in_pivot'       => DB::connection('sibi')->table('application_expedients')
                                        ->where('application_id', $requestNumber)
                                        ->orderBy('requirement_id')
                                        ->get(['requirement_id', 'application_id', 'user_id']),
        ]);
    }

    /**
     * POST /api/sibi/expedients/{id}/approve
     * Fuerza la aprobación (solo si cumple los obligatorios).
     */
    public function approve(string $requestNumber): JsonResponse
    {
        $request = Application::with('requirements')->findOrFail($requestNumber);

        if (!$request->hasAllMandatoryRequirements()) {
            return response()->json([
                'error'   => 'Faltan requisitos indispensables para aprobar la solicitud.',
                'missing' => $request->missingMandatoryRequirements()->map(fn ($r) => [
                    'id'          => $r->id,
                    'description' => $r->description,
                    'person_type' => $r->person_type,
                ]),
            ], 422);
        }

        $this->approveRequest($request);

        return response()->json([
            'message'        => 'Solicitud aprobada correctamente.',
            'application_id' => $request->id,
            'status'         => Status::approved()->name,
        ]);
    }

    /* ============================================================
     |  LÓGICA INTERNA
     ============================================================ */

    /**
     * Evalúa el estado de la solicitud y cambia a "Aprobada" si ya
     * cumple con todos los requisitos indispensables.
     * Si no, la deja en "Solicitud Recibida".
     * NO toca estatus posteriores (3..13).
     */
    protected function evaluateStatus(Application $request): void
    {
        $request->load('requirements');

        $currentId = $request->currentStatus?->status_id;

        // Si ya pasó a un estatus posterior (3..13), NO retroceder
        if ($currentId !== null && $currentId > Status::APPROVED) {
            return;
        }

        $received = Status::received();     // id 1
        $approved = Status::approved();     // id 2

        if (!$received || !$approved) {
            return;
        }

        // ¿Ya tiene todos los obligatorios?
        if ($request->hasAllMandatoryRequirements()) {
            if ($currentId !== Status::APPROVED) {
                $this->approveRequest($request);
            }
            return;
        }

        // No cumple → volver a "Solicitud Recibida" y retirar la aprobación
        if ($currentId !== Status::RECEIVED) {
            ApplicationStatus::where('application_id', $request->id)
                ->where('status_id', Status::APPROVED)
                ->delete();

            ApplicationStatus::record(
                $request->id,
                Status::RECEIVED,
                'Solicitud en revisión de requisitos.'
            );
        }
    }

    /**
     * Aprueba la solicitud registrando el cambio de estatus.
     */
    protected function approveRequest(Application $request): void
    {
        $approved = Status::approved();

        if (!$approved) {
            return;
        }

        DB::connection('sibi')->transaction(function () use ($request) {
            ApplicationStatus::record(
                $request->id,
                Status::APPROVED,
                'Solicitud aprobada tras verificación de requisitos indispensables.'
            );
        });
    }

    /**
     * Verifica si la solicitud ya tiene un estatus específico.
     */
    protected function markerUserId(HttpRequest $http): ?int
    {
        $token = $http->bearerToken();
        if (! $token || ! str_contains($token, '|')) {
            return null;
        }

        $tokenData = PersonalAccessToken::where('token', hash('sha256', explode('|', $token, 2)[1]))->first();
        if (! $tokenData) {
            return null;
        }

        return SystemUser::find($tokenData->tokenable_id)?->user_id;
    }

    protected function syncMarkedRequirements(Application $request, array $input, ?int $userId): void
    {
        $existing = $request->requirements()->get()->keyBy('id');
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

        if ($attach !== []) {
            $request->requirements()->syncWithoutDetaching($attach);
        }

        if ($detach !== []) {
            $request->requirements()->detach($detach);
        }
    }

    protected function markedRequirements(Application $request)
    {
        return $request->requirements()->orderBy('requirements.id')->get()->each(function ($requirement) {
            $requirement->pivot->checked = true;
        });
    }

}