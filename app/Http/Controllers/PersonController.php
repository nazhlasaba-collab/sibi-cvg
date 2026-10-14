<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\LegalEntity;
use App\Models\Request;
use App\Models\RequestStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PersonController extends ApiController
{
    /**
     * GET /api/sibi/persons
     */
    public function index(HttpRequest $httpRequest)
    {
        $query = Person::query();

        $query = $this->withSearch($query, ['first_name', 'last_name', 'person_id', 'tax_id', 'rif']);
        $query = $this->withSort($query, 'last_name', self::ASC);

        $data = $query->paginate($httpRequest->per_page ?? 15);

        return $this->returnOne('Personas obtenidas.', 200, $this->getStruct($data));
    }

    /**
     * GET /api/sibi/requests/{request_number}/person
     */
    public function showByRequest(string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Debe registrar la solicitud antes de consultar el solicitante.', 400, null);
        }

        $person = $request->person()->with([
            'legalEntity',
            'familyLinks.person',
            'familyLinks.relationship',
        ])->first();

        if (! $person) {
            return $this->returnOne('Esta solicitud aún no tiene solicitante registrado.', 404, null);
        }

        return $this->returnOne('Solicitante obtenido.', 200, $person);
    }

    /**
     * POST /api/sibi/persons
     * Crea una persona SIN solicitud (familiar o adjudicatario).
     */
    public function store(HttpRequest $httpRequest)
    {
        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'required|in:N,J',
            'tax_id_prefix'     => 'required|string|max:1',
            'tax_id'            => 'required|string|max:9',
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

            // Normalizar
            $data['tax_id_prefix'] = strtoupper($data['tax_id_prefix']);
            $data['rif']           = ! empty($data['rif'])        ? $data['rif']                   : null;
            $data['rif_prefix']    = ! empty($data['rif_prefix']) ? strtoupper($data['rif_prefix']) : null;

            // ✅ person_id siempre desde la cédula (obligatoria)
            $personId = $data['tax_id_prefix'] . '-' . $data['tax_id'];

            if (Person::where('person_id', $personId)->exists()) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Esta persona ya está registrada.', 409, null);
            }

            // Persona suelta
            $data['request_number'] = null;

            $person = Person::create(array_merge($data, ['person_id' => $personId]));

            DB::connection('sibi')->commit();

            return $this->returnOne('Persona registrada correctamente.', 201, $person);

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Esta persona ya está registrada.', 409, null);
            }

            return $this->returnOne('Error al registrar la persona.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la persona.', 500, $e->getMessage());
        }
    }

    /**
     * POST /api/sibi/requests/{request_number}/person
     */
    public function storeForRequest(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Debe registrar la solicitud antes de agregar un solicitante.', 400, null);
        }

        if ($request->hasApplicant()) {
            return $this->returnOne('Esta solicitud ya tiene un solicitante registrado.', 409, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'required|in:N,J',
            'tax_id_prefix'     => 'required|string|max:1',
            'tax_id'            => 'required|string|max:9',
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

            // Normalizar
            $data['tax_id_prefix'] = strtoupper($data['tax_id_prefix']);
            $data['rif']           = ! empty($data['rif'])        ? $data['rif']                   : null;
            $data['rif_prefix']    = ! empty($data['rif_prefix']) ? strtoupper($data['rif_prefix']) : null;

            // ✅ person_id siempre desde la cédula
            $personId = $data['tax_id_prefix'] . '-' . $data['tax_id'];

            // Pre-chequeo 1: ¿ya hay persona asociada a ESTA solicitud?
            $yaAsociada = Person::where('request_number', $request->request_number)->exists();

            if ($yaAsociada) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Este solicitante ya está asociado a esta solicitud.', 409, null);
            }

            $person = Person::find($personId);

            // Pre-chequeo 2: persona ya registrada en OTRA solicitud
            if ($person && $person->request_number && $person->request_number !== $request->request_number) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Esta persona ya es solicitante de otra solicitud.', 409, null);
            }

            $data['request_number'] = $request->request_number;

            if (! $person) {
                $person = Person::create(array_merge($data, ['person_id' => $personId]));
            } else {
                $person->update($data);
            }

            $observation = 'Solicitante registrado: ' . $person->person_id;
            $alreadyAdvanced = RequestStatus::where('request_number', $request->request_number)
                ->where('status_id', '>', 1)
                ->exists();

            if ($alreadyAdvanced) {
                RequestStatus::where('request_number', $request->request_number)
                    ->where('status_id', 1)
                    ->update(['observation' => $observation]);
            } else {
                RequestStatus::record($request->request_number, 1, $observation);
            }

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitante registrado correctamente.', 201, $person);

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
     * PUT /api/sibi/requests/{request_number}/person
     */
    public function updateForRequest(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $person = $request->person;

        if (! $person) {
            return $this->returnOne('Esta solicitud aún no tiene solicitante registrado.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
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

        if (array_key_exists('rif', $data) && empty($data['rif'])) {
            $data['rif'] = null;
        }
        if (array_key_exists('rif_prefix', $data) && empty($data['rif_prefix'])) {
            $data['rif_prefix'] = null;
        } elseif (array_key_exists('rif_prefix', $data)) {
            $data['rif_prefix'] = strtoupper($data['rif_prefix']);
        }

        $person->update($data);

        return $this->returnOne('Solicitante actualizado correctamente.', 200, $person->fresh());
    }

    /**
     * POST /api/sibi/requests/{request_number}/person/legal-entity
     */
    public function storeLegalEntity(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request || ! $request->person) {
            return $this->returnOne('Debe registrar la solicitud y el solicitante primero.', 400, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'business_name'           => 'required|string|max:150',
            'tax_id'                  => 'nullable|string|max:15',
            'tax_id_prefix'           => 'nullable|string|max:1',
            'tax_id_number'           => 'nullable|string|max:9',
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
            $data['person_id'] = $request->person->person_id;

            $legal = LegalEntity::updateOrCreate(
                ['person_id' => $request->person->person_id],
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
}