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
     * Devuelve los doce requisitos del catálogo.
     * Filtros: ?only_required=1 &only_active=1
     */
    public function indexRequirements(HttpRequest $http)
    {
        try {
            $query = Requirement::query();

            if ($http->boolean('only_required')) {
                $query->required();
            }

            if ($http->boolean('only_active')) {
                $query->active();
            }

            $data = $query->orderBy('id')->get()->map(function ($r) {
                $type = $r->person_type;

                return [
                    'id'                => $r->id,
                    'description'       => $r->description,
                    'applicant_type'    => $type,
                    'person_type'       => $type,
                    'person_type_label' => match ($type) {
                        'N' => 'Natural',
                        'J' => 'Jurídico',
                        'T' => 'Todos',
                        default => null,
                    },
                    'is_required'       => $r->is_required,
                    'is_active'         => (bool) $r->is_active,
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

            $requirementsInput = $this->requirementsInput($http);
            \Illuminate\Support\Facades\Log::info('expedient.store', [
                'application_id' => $applicationId,
                'content'        => $http->getContent(),
                'all'            => $http->all(),
                'parsed'         => $requirementsInput,
            ]);

            $this->syncMarkedRequirements($application, $requirementsInput, $this->markerUserId($http));
            $this->evaluateStatus($application);
            $application->refresh();

            $data = [
                'application_id' => $application->id,
                'status'         => $application->currentStatus?->status?->name,
                'can_approve'    => $application->hasAllMandatoryRequirements(),
                'requirements'   => $this->getAllRequirementsStatus($application, checkedOnly: true),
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

            if (! $application->hasApplicant()) {
                return $this->returnOne('No se puede guardar el expediente sin solicitante.', 422, null);
            }

            $requirementsInput = $this->requirementsInput($http);
            \Illuminate\Support\Facades\Log::info('expedient.update', [
                'application_id' => $applicationId,
                'content'        => $http->getContent(),
                'all'            => $http->all(),
                'parsed'         => $requirementsInput,
            ]);

            $this->syncMarkedRequirements($application, $requirementsInput, $this->markerUserId($http));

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

            return $this->returnOne('Requisitos obtenidos.', 200, $this->snapshot($application));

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
     * Misma carga que GET /expedients/{id}.
     */
    public function snapshot(Application $application): array
    {
        return [
            'application_id' => $application->id,
            'can_approve'    => $application->hasAllMandatoryRequirements(),
            'requirements'   => $this->getAllRequirementsStatus($application),
        ];
    }

    /**
     * Devuelve los doce requisitos del catálogo,
     * indicando con `is_checked` si fueron consignados o no.
     */
    protected function getAllRequirementsStatus(Application $application, bool $checkedOnly = false)
    {
        $allRequirements = Requirement::query()
            ->orderBy('id')
            ->get();

        // Obtenemos los IDs de los requisitos que ya están en el pivote
        $compliedIds = $application->requirements()->pluck('requirements.id');

        return $allRequirements->map(function ($r) use ($compliedIds, $checkedOnly) {
            $checked = $compliedIds->contains($r->id);

            if ($checkedOnly) {
                return [
                    'id'         => $r->id,
                    'is_checked' => $checked,
                ];
            }

            $type = $r->person_type;

            return [
                'id'                => $r->id,
                'description'       => $r->description,
                'applicant_type'    => $type,
                'person_type'       => $type,
                'person_type_label' => match ($type) {
                    'N' => 'Natural',
                    'J' => 'Jurídico',
                    'T' => 'Todos',
                    default => null,
                },
                'is_required'       => $r->is_required,
                'is_required_bool'  => $r->is_required_bool,
                'is_active'         => (bool) $r->is_active,
                'is_checked'        => $checked,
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

    /**
     * Obtiene los requisitos desde el cuerpo de la petición aceptando los
     * formatos más comunes usados por el frontend.
     */
    protected function requirementsInput(HttpRequest $http): array
    {
        $keys = ['requirements', 'requisitos', 'checked_requirements', 'requirement_ids'];

        foreach ($keys as $key) {
            if ($http->has($key)) {
                return $this->decodeRequirementsValue($http->input($key));
            }
        }

        $data = $http->input('data');
        if (is_array($data)) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $data)) {
                    return $this->decodeRequirementsValue($data[$key]);
                }
            }
        }

        $all = $http->all();
        unset($all['_method'], $all['_token'], $all['data']);

        if ($all === []) {
            $decoded = json_decode($http->getContent(), true);

            if (is_array($decoded)) {
                foreach ($keys as $key) {
                    if (array_key_exists($key, $decoded)) {
                        return $this->decodeRequirementsValue($decoded[$key]);
                    }
                }

                if (is_array($decoded['data'] ?? null)) {
                    foreach ($keys as $key) {
                        if (array_key_exists($key, $decoded['data'])) {
                            return $this->decodeRequirementsValue($decoded['data'][$key]);
                        }
                    }
                }

                return $this->decodeRequirementsValue($decoded);
            }
        }

        return $this->decodeRequirementsValue($all);
    }

    protected function decodeRequirementsValue(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }

            if (str_contains($value, ',')) {
                return array_values(array_filter(
                    array_map('trim', explode(',', $value)),
                    fn ($item) => $item !== ''
                ));
            }
        }

        return is_array($value) ? $value : [$value];
    }

    protected function syncMarkedRequirements(Application $application, array $input, ?int $userId): void
    {
        $existing = $application->requirements()->get()->keyBy('id');
        $validIds = array_fill_keys(Requirement::pluck('id')->map(fn ($id) => (int) $id)->all(), true);

        $attach = [];
        $detach = [];

        foreach ($this->normalizeRequirementsInput($input) as [$id, $checked]) {
            if (! isset($validIds[$id])) {
                continue;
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

    protected function normalizeRequirementsInput(array $input): array
    {
        if (
            isset($input['requirement_id'])
            || isset($input['requirementId'])
            || isset($input['req_id'])
            || isset($input['requirement'])
            || isset($input['id'])
        ) {
            $input = [$input];
        }

        $isList = array_is_list($input);
        $normalized = [];

        foreach ($input as $key => $item) {
            if (is_array($item)) {
                $id = (int) (
                    $item['requirement_id']
                    ?? $item['requirementId']
                    ?? $item['req_id']
                    ?? $item['requirement']
                    ?? $item['id']
                    ?? ($isList ? 0 : $key)
                );

                if ($id <= 0) {
                    continue;
                }

                $checked = $this->toBoolean(
                    $item['checked']
                    ?? $item['is_checked']
                    ?? $item['selected']
                    ?? $item['value']
                    ?? true
                );

                $normalized[] = [$id, $checked];
                continue;
            }

            if (! $isList) {
                $normalized[] = [(int) $key, $this->toBoolean($item)];
                continue;
            }

            $id = (int) $item;
            if ($id <= 0) {
                continue;
            }

            $normalized[] = [$id, true];
        }

        return $normalized;
    }

    protected function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $parsed ?? (bool) $value;
        }

        return (bool) $value;
    }
}