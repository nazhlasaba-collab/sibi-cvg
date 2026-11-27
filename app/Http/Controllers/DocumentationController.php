<?php

namespace App\Http\Controllers;

use App\Enums\InspectionStatusEnum;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Authority;
use App\Models\ApplicationStatus;
use App\Models\Documentation;
use App\Models\Inspection;
use App\Models\PersonalAccessToken;
use App\Models\Status;
use App\Models\SystemUser;
use App\Models\User;
use App\Models\Protocolization; 
use App\Services\AdjudicationDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Validator;

class DocumentationController extends ApiController
{
    public function __construct(protected AdjudicationDocument $documents)
    {
    }

    /**
     * GET /api/v1/application/{id}/documentation
     */
    public function show(string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $inspection = $this->culminatedInspection($applicationId);
        if (! $inspection) {
            return $this->returnOne('Debe culminar la inspección antes de generar el documento.', 422, null);
        }

        $saved = Documentation::where('application_id', $application->id)->first();
        if ($saved) {
            return $this->returnOne(
                'Documento de adjudicación obtenido.',
                200,
                $this->payload($application, $inspection, $saved, true)
            );
        }

        $format = $this->documents->activeFormat($application);
        if (! $format) {
            return $this->returnOne('No hay un formato de adjudicación activo para esta solicitud.', 422, null);
        }

        $draft = new Documentation([
            'application_id' => $application->id,
            'format_id'      => $format->format_id,
            'document'       => $this->documents->fill($application, $inspection, $format->paragraph, $format),
        ]);

        return $this->returnOne(
            'Formato de adjudicación obtenido.',
            200,
            $this->payload($application, $inspection, $draft, false)
        );
    }

    /**
     * GET /api/v1/application/{id}/documentation/progress
     * Documento exige inspección culminada; visado exige documento; registro exige visado; protocolizar exige registro.
     */
    public function progress(string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Debe registrar la solicitud antes de continuar.', 404, $this->emptyDocumentationProgress());
        }

        $documentation = Documentation::where('application_id', $application->id)->first();
        $inspeccionCulminada = $this->culminatedInspection($application->id) !== null;
        $documento = $documentation !== null && filled($documentation->pdf_path);
        $visado = $documentation !== null && $documentation->review_date !== null;
        $registro = $documentation !== null && $documentation->sent_to_notary_date !== null;
        $protocolizado = $documentation !== null && strtoupper((string) $documentation->is_notarized) === 'S';

        return $this->returnOne('Avance del documento obtenido.', 200, [
            'application_id'        => $application->id,
            'inspeccion_culminada'  => $inspeccionCulminada,
            'documento'             => $documento,
            'visado'                => $visado,
            'registro'              => $registro,
            'protocolizado'         => $protocolizado,
            'can_documento'         => $inspeccionCulminada,
            'can_visado'            => $documento,
            'can_registro'          => $visado,
            'can_protocolizado'     => $registro,
        ]);
    }

    protected function emptyDocumentationProgress(): array
    {
        return [
            'inspeccion_culminada' => false,
            'documento'            => false,
            'visado'               => false,
            'registro'             => false,
            'protocolizado'        => false,
            'can_documento'        => false,
            'can_visado'           => false,
            'can_registro'         => false,
            'can_protocolizado'    => false,
        ];
    }

    /**
     * POST /api/v1/application/{id}/documentation
     */
    public function store(HttpRequest $http, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $inspection = $this->culminatedInspection($applicationId);
        if (! $inspection) {
            return $this->returnOne('Debe culminar la inspección antes de generar el documento.', 422, null);
        }

        $validator = Validator::make($http->all(), [
            'document' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $format = $this->documents->activeFormat($application);
        $existing = Documentation::where('application_id', $application->id)->first();
        if ($existing && ! $this->actorIsAdmin($http)) {
            return $this->returnOne('No posee los permisos para realizar esta acción.', 403, null);
        }

        return $this->saveDocument($http, $application, $inspection, $existing, $format?->format_id);
    }

    /**
     * PUT /api/v1/application/{id}/documentation
     * Solo el administrador puede modificar un documento ya generado.
     */
    public function update(HttpRequest $http, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        if (! $this->actorIsAdmin($http)) {
            return $this->returnOne('No posee los permisos para realizar esta acción.', 403, null);
        }

        $inspection = $this->culminatedInspection($applicationId);
        if (! $inspection) {
            return $this->returnOne('Debe culminar la inspección antes de generar el documento.', 422, null);
        }

        $existing = Documentation::where('application_id', $application->id)->first();
        if (! $existing) {
            return $this->returnOne('Debe generar el documento de adjudicación antes de editarlo.', 422, null);
        }

        $validator = Validator::make($http->all(), [
            'document' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        return $this->saveDocument($http, $application, $inspection, $existing, $existing->format_id);
    }

    protected function saveDocument(
        HttpRequest $http,
        Application $application,
        Inspection $inspection,
        ?Documentation $existing,
        ?int $activeFormatId
    ) {
        $formatId = $activeFormatId ?: $existing?->format_id;

        if (! $formatId) {
            return $this->returnOne('No hay un formato de adjudicación activo para esta solicitud.', 422, null);
        }

        if ($existing && $existing->is_notarized === 'S') {
            return $this->returnOne(
                'Para ver el contenido de este documento vaya al archivo físico',
                200,
                $this->payload($application, $inspection, $existing, true)
            );
        }

        $documentation = $existing ?? new Documentation(['application_id' => $application->id]);
        $documentation->format_id = $formatId;
        $documentation->document = $http->input('document');
        $documentation->created_by_user_id = $documentation->created_by_user_id ?: $this->actorUserId($http);
        $documentation->save();

        try {
            $relative = 'documentation/' . $application->id . '.pdf';
            $absolute = storage_path('app/' . $relative);
            if (! is_dir(dirname($absolute))) {
                mkdir(dirname($absolute), 0777, true);
            }

            $html = view('pdf.adjudication', [
                'body' => $this->cleanHtml($documentation->document),
                'signature' => $this->signatureBlock($application, $documentation),
            ])->render();

            Pdf::loadHTML($html)
                ->setPaper('letter', 'portrait')
                ->save($absolute);

            $documentation->pdf_path = $relative;
            $documentation->generation_date = now()->toDateString();
            $documentation->generation_time = now()->format('h:i a');
            $documentation->save();
        } catch (\Throwable $e) {
            return $this->returnOne(
                'El documento se guardó, pero no se pudo generar el PDF.',
                500,
                $this->payload($application, $inspection, $documentation, true)
            );
        }

        ApplicationStatus::record(
            $application->id,
            Status::ADJ_GENERATED,
            'Documento de adjudicación generado.'
        );

        return $this->returnOne(
            'Documento guardado y PDF generado.',
            200,
            $this->payload($application, $inspection, $documentation, true)
        );
    }

    /**
     * POST /api/v1/application/{id}/documentation/visa
     */
    public function visa(HttpRequest $http, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $documentation = Documentation::where('application_id', $application->id)->first();
        if (! $documentation || ! $documentation->pdf_path) {
            return $this->returnOne('Debe generar el documento de adjudicación antes de visarlo.', 422, null);
        }

        $validator = Validator::make($http->all(), [
            'revision_date' => 'required|date',
            'review_date'   => 'required|date',
            'observations'  => 'nullable|string|max:100',
        ], [
            'revision_date.required' => 'La fecha de revisión es obligatoria.',
            'revision_date.date'     => 'La fecha de revisión no es válida.',
            'review_date.required'   => 'La fecha de visado es obligatoria.',
            'review_date.date'       => 'La fecha de visado no es válida.',
            'observations.max'       => 'Las observaciones no pueden superar 100 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $userId = $this->actorUserId($http);
        $user = $userId ? User::find($userId) : null;
        $reviewer = trim((string) ($user?->fullname ?: $user?->name ?: ''));

        $documentation->revision_date = $http->input('revision_date');
        $documentation->review_date = $http->input('review_date');
        $documentation->observations = $http->input('observations');
        $documentation->reviewed_by_user_id = $userId;
        $documentation->reviewed_by = $reviewer !== '' ? $reviewer : null;
        $documentation->save();

        ApplicationStatus::record(
            $application->id,
            Status::ADJ_VISED,
            'Documento de adjudicación visado.'
        );

        $inspection = $this->culminatedInspection($applicationId);

        return $this->returnOne(
            'Documento visado.',
            200,
            $this->payload($application, $inspection, $documentation, true)
        );
    }

    /**
     * POST /api/v1/application/{id}/documentation/send-to-registry
     */
    public function sendToRegistry(HttpRequest $http, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $documentation = Documentation::where('application_id', $application->id)->first();
        if (! $documentation || ! $documentation->review_date) {
            return $this->returnOne('Debe visar el documento antes de enviarlo a registro.', 422, null);
        }

        $validator = Validator::make($http->all(), [
            'sent_to_notary_date' => 'required|date',
        ], [
            'sent_to_notary_date.required' => 'La fecha de registro es obligatoria.',
            'sent_to_notary_date.date'     => 'La fecha de registro no es válida.',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $documentation->sent_to_notary_date = $http->input('sent_to_notary_date');
        $documentation->save();

        
        ApplicationStatus::record(
            $application->id,
            7,
            'Documento de adjudicación enviado a registro.'
        );

        $inspection = $this->culminatedInspection($applicationId);

        return $this->returnOne(
            'Documento enviado a registro exitosamente.',
            200,
            $this->payload($application, $inspection, $documentation, true)
        );
    }

    /**
     * POST /api/v1/application/{id}/documentation/protocolize
     */
    public function protocolize(HttpRequest $http, string $applicationId)
    {
        $application = Application::find($applicationId);
        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $documentation = Documentation::where('application_id', $application->id)->first();
        if (! $documentation || ! $documentation->sent_to_notary_date) {
            return $this->returnOne('Debe enviar el documento a registro antes de protocolizarlo.', 422, null);
        }

        if ($http->filled('quarter') && ! is_string($http->input('quarter'))) {
            $http->merge(['quarter' => (string) $http->input('quarter')]);
        }

        $validator = Validator::make($http->all(), [
            'date'                => 'required|date',
            'registration_number' => 'required|string|max:191',
            'volume'              => 'nullable|string|max:8',
            'protocol'            => 'required|string|max:30',
            'registry_entry'      => 'nullable|string|max:30',
            'registered'          => 'nullable|string|max:30',
            'folio'               => 'nullable|string|max:30',
            'quarter'             => 'nullable|string|max:12',
            'year'                => 'required|string|max:4',
            'municipality'        => 'required|string|max:60',
            'office'              => 'required|string|max:60',
        ], [
            'date.required'                => 'La fecha es obligatoria.',
            'registration_number.required' => 'El número de registro es obligatorio.',
            'protocol.required'            => 'El protocolo es obligatorio.',
            'year.required'                => 'El año es obligatorio.',
            'municipality.required'        => 'El municipio es obligatorio.',
            'office.required'              => 'La oficina es obligatoria.',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $userId = $this->actorUserId($http);

    
        Protocolization::updateOrCreate(
            ['id' => $documentation->id],
            [
                'date'                    => $http->input('date'),
                'registration_number'     => $http->input('registration_number'),
                'volume'                  => $http->input('volume'),
                'protocol'                => $http->input('protocol'),
                'registry_entry'          => $http->input('registry_entry'),
                'registered'              => $http->input('registered'),
                'folio'                   => $http->input('folio'),
                'quarter'                 => $http->input('quarter'),
                'year'                    => $http->input('year'),
                'municipality'            => $http->input('municipality'),
                'office'                  => $http->input('office'),
                'protocolized_by_user_id' => $userId,
            ]
        );

        
        $documentation->is_notarized = 'S';
        $documentation->notarized_by_user_id = $userId;
        $documentation->save();

        ApplicationStatus::record(
            $application->id,
            8,
            'Documento de adjudicación protocolizado.'
        );

        $inspection = $this->culminatedInspection($applicationId);

        return $this->returnOne(
            'Documento protocolizado exitosamente.',
            200,
            $this->payload($application, $inspection, $documentation, true)
        );
    }

    /**
     * GET /api/v1/application/{id}/documentation.pdf
     */
    public function pdf(string $applicationId)
    {
        $documentation = Documentation::where('application_id', $applicationId)->first();
        $path = $documentation?->pdf_path
            ? storage_path('app/' . $documentation->pdf_path)
            : null;

        if (! $path || ! is_file($path)) {
            return $this->returnOne('El PDF aún no ha sido generado.', 404, null);
        }

        $filename = 'adjudicacion-' . $applicationId . '.pdf';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function culminatedInspection(string $applicationId): ?Inspection
    {
        return Inspection::query()
            ->where('application_id', $applicationId)
            ->where('status', InspectionStatusEnum::CULMINADA->value)
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first();
    }

    protected function payload(Application $application, ?Inspection $inspection, Documentation $documentation, bool $saved): array
    {
        $pdfReady = $saved && $documentation->pdf_path && is_file(storage_path('app/' . $documentation->pdf_path));

        
        $protocolization = $documentation->protocolization;

        return [
            'application_id'       => $application->id,
            'format_id'            => $documentation->format_id,
            'inspection_end_date'  => optional($inspection?->end_date)->format('Y-m-d'),
            'document'             => $documentation->is_notarized === 'S'
                ? 'Para ver el contenido de este documento vaya al archivo físico'
                : $documentation->document,
            'saved'                => $saved,
            'generation_date'      => optional($documentation->generation_date)->format('Y-m-d'),
            'generation_time'      => $documentation->generation_time,
            'pdf_url'              => $pdfReady ? '/api/v1/application/' . $application->id . '/documentation.pdf' : null,
            'revision_date'        => optional($documentation->revision_date)->format('Y-m-d'),
            'review_date'          => optional($documentation->review_date)->format('Y-m-d'),
            'observations'         => $documentation->observations,
            'reviewed_by'          => $documentation->reviewed_by,
            'vised'                => $documentation->review_date !== null,
            
            // Nuevos campos para el Frontend
            'sent_to_notary_date'  => optional($documentation->sent_to_notary_date)->format('Y-m-d'),
            'in_registry'          => $documentation->sent_to_notary_date !== null,
            'protocol_data'        => $protocolization ? [
                'date'                => optional($protocolization->date)->format('Y-m-d'),
                'registration_number' => $protocolization->registration_number,
                'volume'              => $protocolization->volume,
                'protocol'            => $protocolization->protocol,
                'registry_entry'      => $protocolization->registry_entry,
                'registered'          => $protocolization->registered,
                'folio'               => $protocolization->folio,
                'quarter'             => $protocolization->quarter,
                'year'                => $protocolization->year,
                'municipality'        => $protocolization->municipality,
                'office'              => $protocolization->office,
            ] : null,
            'protocolized'         => $documentation->is_notarized === 'S',
        ];
    }

    protected function signatureBlock(Application $application, Documentation $documentation): array
    {
        $application->loadMissing(['applicant', 'adjudicators.applicant']);
        $format = $documentation->format_id
            ? $documentation->format()->first()
            : null;
        $president = $this->documents->signingAuthority($format);
        $plural = strtoupper((string) ($format->form ?? '')) === 'P';

        $adjudicators = $application->adjudicators
            ->sortByDesc(fn ($row) => (int) $row->is_principal)
            ->map(fn ($row) => $this->signer($row->applicant))
            ->filter()
            ->values();

        if ($adjudicators->isEmpty()) {
            $signer = $this->signer($application->applicant);
            $adjudicators = $signer ? collect([$signer]) : collect();
            $plural = false;
        } else {
            $applicant = $this->signer($application->applicant);
            $alreadyListed = $application->adjudicators
                ->contains(fn ($row) => (int) $row->applicant_id === (int) $application->applicant?->id);
            if ($applicant && ! $alreadyListed) {
                $adjudicators->prepend($applicant);
            }
        }

        $femaleApplicant = strtoupper((string) $application->applicant?->gender) === 'F';
        $adjudicatorsTitle = $plural
            ? 'POR "LOS ADJUDICATARIOS"'
            : ($femaleApplicant ? 'POR "LA ADJUDICATARIA"' : 'POR "EL ADJUDICATARIO"');

        $user = $documentation->created_by_user_id
            ? User::find($documentation->created_by_user_id)
            : null;
        $generatedBy = mb_strtoupper(trim((string) ($user?->fullname ?: $user?->name ?: '')), 'UTF-8');

        return [
            'president_name' => $president ? mb_strtoupper(trim($president->name . ' ' . $president->last_name), 'UTF-8') : '',
            'president_title' => $president && $president->isFemale() ? 'Presidenta' : 'Presidente',
            'president_resolution' => trim((string) ($president?->signature_resolution ?: $president?->resolution ?: '')),
            'adjudicators_title' => $adjudicatorsTitle,
            'adjudicators' => $adjudicators->all(),
            'expedient' => $application->id,
            'generated_by' => $generatedBy,
            'generated_at' => now()->format('d/m/Y h:i a'),
        ];
    }

    protected function signer(?Applicant $person): ?array
    {
        if (! $person) {
            return null;
        }

        $name = mb_strtoupper(trim($person->first_name . ' ' . $person->last_name), 'UTF-8');
        if ($name === '') {
            return null;
        }

        return [
            'name' => $name,
            'cedula' => $this->formatCedula($person->cedula_prefix, $person->cedula),
        ];
    }

    protected function formatCedula(?string $prefix, ?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number) ?? '';
        if ($digits === '') {
            return '';
        }

        $formatted = number_format((int) $digits, 0, ',', '.');
        $prefix = strtoupper(trim((string) $prefix));

        return $prefix !== '' ? $prefix . '-' . $formatted : $formatted;
    }

    protected function actorUserId(HttpRequest $http): ?int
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

    protected function actorIsAdmin(HttpRequest $http): bool
    {
        $token = $http->bearerToken();
        if (! $token || ! str_contains($token, '|')) {
            return false;
        }

        $tokenData = PersonalAccessToken::where('token', hash('sha256', explode('|', $token, 2)[1]))->first();
        if (! $tokenData) {
            return false;
        }

        return SystemUser::where('id', $tokenData->tokenable_id)
            ->where('status', self::ACTIVE)
            ->first()
            ?->hasRole('admin') ?? false;
    }

    protected function cleanHtml(string $html): string
    {
        return preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
    }
}