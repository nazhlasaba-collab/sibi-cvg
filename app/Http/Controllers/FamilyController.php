<?php

namespace App\Http\Controllers;

use App\Models\Adjudicator;
use App\Models\Family;
use App\Models\Person;
use App\Models\Request as Solicitud;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FamilyController extends ApiController
{
    /**
     * GET /api/sibi/requests/{request_number}/families
     * Lista los familiares de la solicitud, con el solicitante al que se refieren.
     */
    public function index(string $requestNumber)
    {
        $request = Solicitud::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $families = Family::with(['person', 'relationship', 'applicant'])
            ->where('request_number', $requestNumber)
            ->get();

        return $this->returnOne('Familiares obtenidos.', 200, $families);
    }

    
    public function store(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Solicitud::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $applicant = $request->person;

        if (! $applicant) {
            return $this->returnOne('Debe registrar el solicitante antes de agregar familiares.', 400, null);
        }

        $validator = Validator::make($httpRequest->all(), [
    'tax_id_prefix'   => 'required|string|max:1',
    'tax_id'          => 'required|string|max:9',       
    'relationship_id' => 'nullable|integer|exists:sibi.relationships,id',
]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();

        // Construir person_id del familiar
       $familyPersonId = strtoupper($data['tax_id_prefix']) . '-' . $data['tax_id'];

        if ($familyPersonId === $applicant->person_id) {
            return $this->returnOne('No puede agregar al solicitante como familiar de sí mismo.', 422, null);
        }

        // Traer la persona de `people`
        $familyPerson = Person::find($familyPersonId);

        if (! $familyPerson) {
            return $this->returnOne(
                'La persona no existe. Regístrela primero en personas.',
                404,
                null
            );
        }

        DB::connection('sibi')->beginTransaction();

        try {
            // ¿Ya está asociado?
            $exists = Family::where('request_number', $requestNumber)
                ->where('person_id', $familyPersonId)
                ->exists();

            if ($exists) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Este familiar ya está asociado a la solicitud.', 409, null);
            }

            $family = Family::create([
                'request_number'  => $requestNumber,
                'person_id'       => $familyPersonId,   // ← familiar
                'relationship_id' => $data['relationship_id'] ?? null,
            ]);

            DB::connection('sibi')->commit();

            return $this->returnOne(
                'Familiar asociado correctamente.',
                201,
                $family->load(['person', 'relationship', 'applicant'])
            );

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Este familiar ya está asociado a la solicitud.', 409, null);
            }

            return $this->returnOne('Error al asociar el familiar.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al asociar el familiar.', 500, $e->getMessage());
        }
    }

    /**
     * PUT /api/sibi/requests/{request_number}/families/{id}
     * Solo permite cambiar la relación (parentesco).
     */
    public function update(HttpRequest $httpRequest, string $requestNumber, int $id)
    {
        $family = Family::where('request_number', $requestNumber)->find($id);

        if (! $family) {
            return $this->returnOne('Familiar no encontrado.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'relationship_id' => 'nullable|integer|exists:sibi.relationships,id',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $family->update($validator->validated());

        return $this->returnOne(
            'Familiar actualizado correctamente.',
            200,
            $family->fresh(['person', 'relationship', 'applicant'])
        );
    }

    /**
     * DELETE /api/sibi/requests/{request_number}/families/{id}
     */
    public function destroy(string $requestNumber, int $id)
    {
        $family = Family::where('request_number', $requestNumber)->find($id);

        if (! $family) {
            return $this->returnOne('Familiar no encontrado.', 404, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            // Si el familiar era adjudicatario, desasociarlo también
            Adjudicator::where('request_number', $requestNumber)
                ->where('person_id', $family->person_id)
                ->delete();

            $family->delete();

            DB::connection('sibi')->commit();

            return $this->returnOne('Familiar desasociado correctamente.', 200, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al desasociar el familiar.', 500, $e->getMessage());
        }
    }
}