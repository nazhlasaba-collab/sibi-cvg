<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\LegalEntity;
use App\Models\Application;
use App\Models\ApplicationStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApplicantController extends ApiController
{
    /**
     * GET /api/sibi/applicants
     */
    public function index(HttpRequest $httpRequest)
    {
        $query = Applicant::query();

        $query = $this->withSearch($query, ['first_name', 'last_name', 'applicant_id', 'cedula', 'rif']);
        $query = $this->withSort($query, 'last_name', self::ASC);

        $data = $query->paginate($httpRequest->per_page ?? 15);

        return $this->returnOne('Solicitantes obtenidos.', 200, $this->getStruct($data));
    }

    /**
     * GET /api/sibi/application/{id}/applicant
     */
    public function showByApplication(string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Debe registrar la solicitud antes de consultar el solicitante.', 400, null);
        }

        $applicant = $application->person()->with([
            'legalEntity',
            'familyLinks.person',
            'familyLinks.relationship',
        ])->first();

        if (! $applicant) {
            return $this->returnOne('Esta solicitud aún no tiene solicitante registrado.', 404, null);
        }

        return $this->returnOne('Solicitante obtenido.', 200, $applicant);
    }

    /**
     * POST /api/sibi/applicants
     */
    public function store(HttpRequest $httpRequest)
    {
        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'required|in:N,J',
            'cedula_prefix'     => 'required|string|max:1',
            'cedula'            => 'required|string|max:9',
            'rif_prefix'        => 'nullable|string|max:1',
            'rif'               => 'nullable|string|max:15',
            'first_name'        => 'required|string|max:50',
            'last_name'         => 'required|string|max:50',
            'marital_status'    => 'nullable|string|max:20',
            'nationality'       => 'nullable|string|max:20',
            'occupation'        => 'nullable|string|max:50',
            'phone'             => 'nullable|string|max:30',
            'gender'            => 'nullable|in:M,F,O',
            'birth_date'        => 'nullable|date',
            'address'           => 'nullable|string|max:250',
            'alternate_address' => 'nullable|string|max:250',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $data = $validator->validated();

            $data = $this->normalizeApplicantInput($data);

            if ($this->applicantExistsByCedula($data['cedula_prefix'], $data['cedula'])) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Este solicitante ya está registrado.', 409, null);
            }

            $data['application_id'] = null;

            $applicant = Applicant::create($data);

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitante registrado correctamente.', 201, $applicant);

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Este solicitante ya está registrado.', 409, null);
            }

            return $this->returnOne('Error al registrar el solicitante.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar el solicitante.', 500, $e->getMessage());
        }
    }

    /**
     * POST /api/sibi/application/{id}/applicant
     */
    public function storeForApplication(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Debe registrar la solicitud antes de agregar un solicitante.', 400, null);
        }

        if ($application->hasApplicant()) {
            return $this->returnOne('Esta solicitud ya tiene un solicitante registrado.', 409, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'required|in:N,J',
            'cedula_prefix'     => 'required|string|max:1',
            'cedula'            => 'required|string|max:9',
            'rif_prefix'        => 'nullable|string|max:1',
            'rif'               => 'nullable|string|max:15',
            'first_name'        => 'required|string|max:50',
            'last_name'         => 'required|string|max:50',
            'marital_status'    => 'nullable|string|max:20',
            'nationality'       => 'nullable|string|max:20',
            'occupation'        => 'nullable|string|max:50',
            'phone'             => 'nullable|string|max:30',
            'gender'            => 'nullable|in:M,F,O',
            'birth_date'        => 'nullable|date',
            'address'           => 'nullable|string|max:250',
            'alternate_address' => 'nullable|string|max:250',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $data = $validator->validated();

            $data = $this->normalizeApplicantInput($data);

            $yaAsociada = Applicant::where('application_id', $application->id)->exists();

            if ($yaAsociada) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Este solicitante ya está asociado a esta solicitud.', 409, null);
            }

            $applicant = Applicant::query()
                ->where('cedula_prefix', $data['cedula_prefix'])
                ->where('cedula', $data['cedula'])
                ->first();

            if ($applicant && $applicant->application_id && $applicant->application_id !== $application->id) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Este solicitante ya está asociado a otra solicitud.', 409, null);
            }

            $data['application_id'] = $application->id;

            if (! $applicant) {
                $applicant = Applicant::create($data);
            } else {
                $applicant->update($data);
            }

            $observation = 'Solicitante registrado: ' . $applicant->person_id;
            $alreadyAdvanced = ApplicationStatus::where('application_id', $application->id)
                ->where('status_id', '>', 1)
                ->exists();

            if ($alreadyAdvanced) {
                ApplicationStatus::where('application_id', $application->id)
                    ->where('status_id', 1)
                    ->update(['observation' => $observation]);
            } else {
                ApplicationStatus::record($application->id, 1, $observation);
            }

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitante registrado correctamente.', 201, $applicant);

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Este solicitante ya está asociado a otra solicitud.', 409, null);
            }

            return $this->returnOne('Error al registrar el solicitante.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar el solicitante.', 500, $e->getMessage());
        }
    }

    /**
     * PUT /api/sibi/application/{id}/applicant
     */
    public function updateForApplication(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $applicant = $application->person;

        if (! $applicant) {
            return $this->storeForApplication($httpRequest, $applicationId);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'sometimes|in:N,J',
            'cedula_prefix'     => 'sometimes|required|string|max:1',
            'cedula'            => 'sometimes|required|string|max:9',
            'first_name'        => 'sometimes|string|max:50',
            'last_name'         => 'sometimes|string|max:50',
            'marital_status'    => 'nullable|string|max:20',
            'nationality'       => 'nullable|string|max:20',
            'occupation'        => 'nullable|string|max:50',
            'phone'             => 'nullable|string|max:30',
            'gender'            => 'nullable|in:M,F,O',
            'birth_date'        => 'nullable|date',
            'address'           => 'nullable|string|max:250',
            'alternate_address' => 'nullable|string|max:250',
            'rif_prefix'        => 'nullable|string|max:1',
            'rif'               => 'nullable|string|max:15',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();

        if (isset($data['cedula']) || isset($data['cedula_prefix'])) {
            $prefix = strtoupper($data['cedula_prefix'] ?? $applicant->cedula_prefix);
            $number = $data['cedula'] ?? $applicant->cedula;
            $taken = Applicant::query()
                ->where('cedula_prefix', $prefix)
                ->where('cedula', $number)
                ->where('applicant_id', '!=', $applicant->getKey())
                ->exists();

            if ($taken) {
                return $this->returnOne('Este solicitante ya está registrado.', 409, null);
            }

            $data['cedula_prefix'] = $prefix;
            $data['cedula'] = $number;
        }

        if (array_key_exists('rif', $data) && empty($data['rif'])) {
            $data['rif'] = null;
        }
        if (array_key_exists('rif_prefix', $data) && empty($data['rif_prefix'])) {
            $data['rif_prefix'] = null;
        } elseif (array_key_exists('rif_prefix', $data)) {
            $data['rif_prefix'] = strtoupper($data['rif_prefix']);
        }

        $applicant->update($data);

        return $this->returnOne('Solicitante actualizado correctamente.', 200, $applicant->fresh());
    }

    /**
     * POST /api/sibi/application/{id}/applicant/legal-entity
     */
    public function storeLegalEntity(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application || ! $application->person) {
            return $this->returnOne('Debe registrar la solicitud y el solicitante primero.', 400, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'business_name'           => 'required|string|max:150',
            'cedula_prefix'           => 'nullable|string|max:1',
            'cedula'                  => 'nullable|string|max:15',
            'representative_name'     => 'nullable|string|max:100',
            'representative_id'       => 'nullable|string|max:12',
            'representative_position' => 'nullable|string|max:50',
            'company_phone'           => 'nullable|string|max:30',
            'company_email'           => 'nullable|email|max:100',
            'fiscal_address'          => 'nullable|string|max:250',
            'incorporation_date'      => 'nullable|date',
            'commercial_registry'     => 'nullable|string|max:50',
            'volume'                  => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $data = $validator->validated();

            if (isset($data['cedula_prefix'])) {
                $data['cedula_prefix'] = strtoupper($data['cedula_prefix']);
            }

            $data['person_id'] = $application->person->person_id;

            $legal = LegalEntity::updateOrCreate(
                ['applicant_id' => $application->person->getKey()],
                $data
            );

            DB::connection('sibi')->commit();

            return $this->returnOne('Datos jurídicos registrados.', 201, $legal);

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Ya existe un registro jurídico para este solicitante.', 409, null);
            }

            return $this->returnOne('Error al registrar los datos jurídicos.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar los datos jurídicos.', 500, $e->getMessage());
        }
    }

    protected function normalizeApplicantInput(array $data): array
    {
        if (isset($data['cedula_prefix'])) {
            $data['cedula_prefix'] = strtoupper($data['cedula_prefix']);
        }

        if (isset($data['person_type'])) {
            $data['applicant_type'] = $data['person_type'];
            unset($data['person_type']);
        }

        $data['rif']        = ! empty($data['rif']) ? $data['rif'] : null;
        $data['rif_prefix'] = ! empty($data['rif_prefix']) ? strtoupper($data['rif_prefix']) : null;

        return $data;
    }

    protected function applicantExistsByCedula(string $prefix, string $number): bool
    {
        return Applicant::query()
            ->where('cedula_prefix', strtoupper($prefix))
            ->where('cedula', $number)
            ->exists();
    }
}
