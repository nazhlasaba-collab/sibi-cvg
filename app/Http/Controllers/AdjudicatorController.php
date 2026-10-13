<?php

namespace App\Http\Controllers;

use App\Models\Adjudicator;
use App\Models\Family;
use App\Models\Request as Solicitud;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdjudicatorController extends ApiController
{
    public function index(string $requestNumber)
{
    $request = Solicitud::find($requestNumber);

    if (! $request) {
        return $this->returnOne('Solicitud no encontrada.', 404, null);
    }

    $applicant = $request->person;   // solicitante principal

    $adjudicators = Adjudicator::with('person')   // ✅ solo 'person'
        ->where('request_number', $requestNumber)
        ->get()
        ->map(function ($adj) use ($applicant, $requestNumber) {
            // Adjuntar el solicitante principal
            $adj->setAttribute('applicant', $applicant);

            // Traer el parentesco si esa persona está registrada como familiar
            $family = \App\Models\Family::with('relationship')
                ->where('request_number', $requestNumber)
                ->where('person_id', $adj->person_id)
                ->first();

            $adj->setAttribute('relationship', $family?->relationship);

            return $adj;
        });

    return $this->returnOne('Adjudicatarios obtenidos.', 200, $adjudicators);
}

    public function store(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Solicitud::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_id' => 'required|string|max:12|exists:sibi.people,person_id',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data     = $validator->validated();
        $personId = $data['person_id'];

        $applicant   = $request->person;
        $isApplicant = $applicant && $applicant->person_id === $personId;

       
        $isFamily = Family::where('request_number', $requestNumber)
            ->where('person_id', $personId)
            ->exists();

        if (! $isApplicant && ! $isFamily) {
            return $this->returnOne(
                'Solo el solicitante o sus familiares registrados pueden ser adjudicatarios.',
                422,
                null
            );
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $exists = Adjudicator::where('request_number', $requestNumber)
                ->where('person_id', $personId)
                ->exists();

            if ($exists) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Esta persona ya está registrada como adjudicataria en esta solicitud.', 409, null);
            }

            $adjudicator = Adjudicator::create([
                'request_number' => $requestNumber,
                'person_id'      => $personId,
            ]);

            DB::connection('sibi')->commit();

            return $this->returnOne(
                'Adjudicatario registrado correctamente.',
                201,
                $adjudicator->load('person')
            );

        } catch (QueryException $e) {
            DB::connection('sibi')->rollBack();

            if ((string) $e->getCode() === '23505') {
                return $this->returnOne('Esta persona ya está registrada como adjudicataria en esta solicitud.', 409, null);
            }

            return $this->returnOne('Error al registrar el adjudicatario.', 500, $e->getMessage());

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar el adjudicatario.', 500, $e->getMessage());
        }
    }

    /**
     * DELETE /api/sibi/requests/{request_number}/adjudicators/{id}
     */
    public function destroy(string $requestNumber, int $id)
    {
        $adjudicator = Adjudicator::where('request_number', $requestNumber)->find($id);

        if (! $adjudicator) {
            return $this->returnOne('Adjudicatario no encontrado.', 404, null);
        }

        $adjudicator->delete();

        return $this->returnOne('Adjudicatario desasociado correctamente.', 200, null);
    }
}