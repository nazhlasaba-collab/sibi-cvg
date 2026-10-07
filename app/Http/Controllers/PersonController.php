<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\LegalEntity;
use App\Models\Request;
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

        $query = $this->withSearch($query, ['first_name', 'last_name', 'person_id', 'tax_id']);
        $query = $this->withSort($query, 'last_name', self::ASC);

        $data = $query->paginate($httpRequest->per_page ?? 15);

        return $this->returnOne('Solicitantes obtenidos.', 200, $this->getStruct($data));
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

        if (! $request->person_id) {
            return $this->returnOne('Esta solicitud aún no tiene solicitante registrado.', 404, null);
        }

        $person = Person::with([
            'legalEntity',
            'familiesAsPerson.familyPerson',
            'familiesAsPerson.relationship',
        ])->find($request->person_id);

        return $this->returnOne('Solicitante obtenido.', 200, $person);
    }

    /**
     * POST /api/sibi/requests/{request_number}/person
     * Crea el solicitante y lo asocia a la solicitud.
     * NO cambia el estado de la solicitud (sigue en "Solicitud Recibida").
     */
    public function storeForRequest(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Debe registrar la solicitud antes de agregar un solicitante.', 400, null);
        }

        if ($request->person_id) {
            return $this->returnOne('Esta solicitud ya tiene un solicitante registrado.', 409, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_type'       => 'required|in:N,J',
            'tax_id_prefix'     => 'required|string|max:1',
            'tax_id'            => 'required|string|max:9',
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
            $personId = $data['tax_id_prefix'] . '-' . $data['tax_id'];

            // ¿Ya existe la persona? (por otra solicitud)
            $person = Person::find($personId);

            if (! $person) {
                $person = Person::create(array_merge($data, ['person_id' => $personId]));
            } else {
                $person->update($data);
            }

            // Asociar a la solicitud
            $request->update(['person_id' => $person->person_id]);

            // Registrar evento en el timeline (sin cambiar de estado)
            DB::connection('sibi')->table('request_statuses')->insert([
                'request_number' => $request->request_number,
                'status_id'      => 1, // Sigue en "Solicitud Recibida"
                'date'           => now(),
                'observation'    => 'Solicitante registrado: ' . $person->person_id,
            ]);

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitante registrado correctamente.', 201, $person);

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

        if (! $request->person_id) {
            return $this->returnOne('Esta solicitud aún no tiene solicitante registrado.', 404, null);
        }

        $person = Person::find($request->person_id);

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
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $person->update($validator->validated());

        return $this->returnOne('Solicitante actualizado correctamente.', 200, $person->fresh());
    }

    /**
     * POST /api/sibi/requests/{request_number}/person/legal-entity
     */
    public function storeLegalEntity(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request || ! $request->person_id) {
            return $this->returnOne('Debe registrar la solicitud y el solicitante primero.', 400, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'business_name'           => 'required|string|max:150',
            'tax_id'                  => 'required|string|max:15',
            'tax_id_prefix'           => 'required|string|max:1',
            'tax_id_number'           => 'required|string|max:9',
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

        $data = $validator->validated();
        $data['person_id'] = $request->person_id;

        $legal = LegalEntity::updateOrCreate(
            ['person_id' => $request->person_id],
            $data
        );

        return $this->returnOne('Datos jurídicos registrados.', 201, $legal);
    }
}