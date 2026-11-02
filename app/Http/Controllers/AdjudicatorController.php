<?php

namespace App\Http\Controllers;

use App\Models\Adjudicator;
use App\Models\Application;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdjudicatorController extends ApiController
{
    /**
     * GET /api/sibi/application/{id}/adjudicators
     */
    public function index(string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $adjudicators = Adjudicator::with(['person', 'relationship'])
            ->where('application_id', $applicationId)
            ->orderByDesc('is_principal')
            ->orderBy('id')
            ->get();

        return $this->returnOne('Adjudicatarios obtenidos.', 200, $adjudicators);
    }

    /**
     * POST /api/sibi/application/{id}/adjudicators
     */
    public function store(HttpRequest $httpRequest, string $applicationId)
    {
        $application = Application::find($applicationId);

        if (! $application) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'person_id'       => 'required|string|max:12|exists:sibi.applicants,applicant_id',
            'relationship_id' => 'nullable|integer|exists:sibi.relationships,id',
            'is_principal'    => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $isPrincipal = (bool) ($data['is_principal'] ?? false);

        DB::connection('sibi')->beginTransaction();

        try {
            $exists = Adjudicator::where('application_id', $applicationId)
                ->where('applicant_id', $data['person_id'])
                ->exists();

            if ($exists) {
                DB::connection('sibi')->rollBack();
                return $this->returnOne('Esta persona ya está registrada como adjudicataria en esta solicitud.', 409, null);
            }

            if ($isPrincipal) {
                Adjudicator::where('application_id', $applicationId)
                    ->where('is_principal', true)
                    ->update(['is_principal' => false]);
            }

            $adjudicator = Adjudicator::create([
                'application_id'  => $applicationId,
                'person_id'       => $data['person_id'],
                'relationship_id' => $data['relationship_id'] ?? null,
                'is_principal'    => $isPrincipal,
            ]);

            DB::connection('sibi')->commit();

            return $this->returnOne(
                'Adjudicatario registrado correctamente.',
                201,
                $adjudicator->load(['person', 'relationship'])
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
     * PUT /api/sibi/application/{id}/adjudicators/{adjudicator}
     */
    public function update(HttpRequest $httpRequest, string $applicationId, int $id)
    {
        $adjudicator = Adjudicator::where('application_id', $applicationId)->find($id);

        if (! $adjudicator) {
            return $this->returnOne('Adjudicatario no encontrado.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'relationship_id' => 'nullable|integer|exists:sibi.relationships,id',
            'is_principal'    => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();

        DB::connection('sibi')->beginTransaction();

        try {
            if (array_key_exists('is_principal', $data) && $data['is_principal']) {
                Adjudicator::where('application_id', $applicationId)
                    ->where('id', '!=', $adjudicator->id)
                    ->where('is_principal', true)
                    ->update(['is_principal' => false]);
            }

            $adjudicator->update($data);

            DB::connection('sibi')->commit();

            return $this->returnOne(
                'Adjudicatario actualizado correctamente.',
                200,
                $adjudicator->fresh(['person', 'relationship'])
            );
        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al actualizar el adjudicatario.', 500, $e->getMessage());
        }
    }

    /**
     * DELETE /api/sibi/application/{id}/adjudicators/{adjudicator}
     */
    public function destroy(string $applicationId, int $id)
    {
        $adjudicator = Adjudicator::where('application_id', $applicationId)->find($id);

        if (! $adjudicator) {
            return $this->returnOne('Adjudicatario no encontrado.', 404, null);
        }

        $adjudicator->delete();

        return $this->returnOne('Adjudicatario desasociado correctamente.', 200, null);
    }
}
