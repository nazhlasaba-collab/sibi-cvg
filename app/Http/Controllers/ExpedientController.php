<?php

namespace App\Http\Controllers;

use App\Models\Request as RequestModel;
use App\Models\RequestStatus;
use App\Models\Requirement;
use App\Models\Status;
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
            ])
        );
    }

    /**
     * POST /api/sibi/expedients/{requestNumber}
     * Crea el expediente. Siempre precarga TODOS los obligatorios en false
     * y luego aplica lo que venga en el request.
     * Reevalúa el estatus automáticamente.
     */
    public function store(HttpRequest $http, string $requestNumber): JsonResponse
    {
        $request = RequestModel::findOrFail($requestNumber);

        if (!$request->hasApplicant()) {
            return response()->json([
                'error' => 'No se puede crear expediente sin solicitante.',
            ], 422);
        }

        // 1) Precargar TODOS los obligatorios en false (según tipo de persona)
        $mandatory = $request->mandatoryRequirementIds()
            ->mapWithKeys(fn ($id) => [$id => ['checked' => false]])
            ->toArray();

        if (!empty($mandatory)) {
            $request->requirements()->syncWithoutDetaching($mandatory);
        }

        // 2) Si envían requisitos, aplicarlos encima
        $input = $http->input('requirements', []);

        if (!empty($input)) {
            $sync = collect($input)->mapWithKeys(function ($item) {
                if (is_array($item)) {
                    return [
                        $item['requirement_id'] => [
                            'checked' => (bool) ($item['checked'] ?? false),
                        ],
                    ];
                }
                return [(int) $item => ['checked' => false]];
            })->toArray();

            $request->requirements()->syncWithoutDetaching($sync);
        }

        // 3) Reevaluar estatus
        $this->evaluateStatus($request);

        $request->refresh();

        return response()->json([
            'message'        => 'Expediente creado correctamente.',
            'request_number' => $request->request_number,
            'status'         => $request->currentStatus?->status?->name,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
            'requirements'   => $request->requirements()->get(),
        ], 201);
    }

    /**
     * PUT /api/sibi/expedients/{requestNumber}/requirements
     * Actualiza los requisitos marcados/desmarcados.
     * Crea los que falten en el pivote y reevalúa el estatus.
     */
    public function updateRequirements(HttpRequest $http, string $requestNumber): JsonResponse
    {
        $request = RequestModel::findOrFail($requestNumber);

        // Convertir el array de entrada al formato que espera sync
        $sync = collect($http->input('requirements', []))->mapWithKeys(function ($item) {
            if (is_array($item)) {
                return [
                    $item['requirement_id'] => [
                        'checked' => (bool) ($item['checked'] ?? false),
                    ],
                ];
            }
            return [(int) $item => ['checked' => false]];
        })->toArray();

        // syncWithoutDetaching: crea los que falten y actualiza los existentes
        // sin eliminar los que no vengan en el request
        $request->requirements()->syncWithoutDetaching($sync);

        $before = $request->currentStatus?->status?->name;

        // Reevaluar estatus (Recibida ↔ Aprobada)
        $this->evaluateStatus($request);

        $request->refresh();

        $after = $request->currentStatus?->status?->name;

        return response()->json([
            'message'        => 'Requisitos actualizados.',
            'request_number' => $request->request_number,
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
            'requirements'   => $request->requirements()->get(),
        ]);
    }

    /**
     * GET /api/sibi/expedients/{requestNumber}/missing
     */
    public function missing(string $requestNumber): JsonResponse
    {
        $request = RequestModel::findOrFail($requestNumber);

        return response()->json([
            'request_number' => $request->request_number,
            'can_approve'    => $request->hasAllMandatoryRequirements(),
            'missing'        => $request->missingMandatoryRequirements()->map(fn ($r) => [
                'id'          => $r->id,
                'description' => $r->description,
                'person_type' => $r->person_type,
            ]),
        ]);
    }

    /**
     * GET /api/sibi/expedients/{requestNumber}/status
     * Devuelve el estatus actual y los requisitos faltantes.
     */
    public function status(string $requestNumber): JsonResponse
    {
        $request = RequestModel::with(['requirements', 'currentStatus.status'])
            ->findOrFail($requestNumber);

        $currentId   = $request->currentStatus?->status_id;
        $currentName = $request->currentStatus?->status?->name ?? 'Sin estatus';

        return response()->json([
            'request_number' => $request->request_number,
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
     * GET /api/sibi/expedients/{requestNumber}/debug
     * Endpoint temporal para ver por qué no se aprueba.
     */
    public function debug(string $requestNumber): JsonResponse
    {
        $request = RequestModel::findOrFail($requestNumber);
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
            'rows_in_pivot'       => DB::table('request_requirements')
                                        ->where('request_number', $requestNumber)
                                        ->orderBy('requirement_id')
                                        ->get(['requirement_id', 'checked']),
        ]);
    }

    /**
     * POST /api/sibi/expedients/{requestNumber}/approve
     * Fuerza la aprobación (solo si cumple los obligatorios).
     */
    public function approve(string $requestNumber): JsonResponse
    {
        $request = RequestModel::with('requirements')->findOrFail($requestNumber);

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
            'request_number' => $request->request_number,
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
    protected function evaluateStatus(RequestModel $request): void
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

        // No cumple → asegurar "Solicitud Recibida"
        if ($currentId !== Status::RECEIVED) {
            RequestStatus::create([
                'request_number' => $request->request_number,
                'status_id'      => Status::RECEIVED,
                'date'           => now()->toDateString(),
                'observation'    => 'Solicitud en revisión de requisitos.',
            ]);
        }
    }

    /**
     * Aprueba la solicitud registrando el cambio de estatus.
     */
    protected function approveRequest(RequestModel $request): void
    {
        $approved = Status::approved();

        if (!$approved) {
            return;
        }

        DB::transaction(function () use ($request) {
            // Evitar duplicar la aprobación
            if ($this->hasStatus($request, Status::APPROVED)) {
                return;
            }

            RequestStatus::create([
                'request_number' => $request->request_number,
                'status_id'      => Status::APPROVED,
                'date'           => now()->toDateString(),
                'observation'    => 'Solicitud aprobada tras verificación de requisitos indispensables.',
            ]);
        });
    }

    /**
     * Verifica si la solicitud ya tiene un estatus específico.
     */
    protected function hasStatus(RequestModel $request, int $statusId): bool
    {
        return RequestStatus::where('request_number', $request->request_number)
            ->where('status_id', $statusId)
            ->exists();
    }
}