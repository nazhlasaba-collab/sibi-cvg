<?php

namespace App\Http\Controllers;

use App\Models\Request;
use App\Models\State;
use App\Models\Municipality;
use App\Models\Parish;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RequestController extends ApiController
{
    /**
     * GET /api/sibi/requests
     */
    public function index(HttpRequest $httpRequest)
    {
        $query = Request::query()
            ->with(['person', 'requestType', 'adjudication', 'regularizationType']);

        $query = $this->withSearch($query, ['request_number']);
        $query = $this->withSort($query, 'date', self::DESC);

        if ($httpRequest->filled('state_id')) {
            $query->where('state_id', $httpRequest->state_id);
        }
        if ($httpRequest->filled('municipality_id')) {
            $query->where('municipality_id', $httpRequest->municipality_id);
        }
        if ($httpRequest->filled('parish_id')) {
            $query->where('parish_id', $httpRequest->parish_id);
        }

        $data = $query->paginate($httpRequest->per_page ?? 15);

        $this->attachLocation($data->getCollection());

        return $this->returnOne('Solicitudes obtenidas.', 200, $this->getStruct($data));
    }

    /**
     * POST /api/sibi/requests
     */
    public function store(HttpRequest $httpRequest)
    {
        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'required|date',
            'person_id'              => 'nullable|string|max:12|exists:sibi.people,person_id',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'nullable|integer|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|integer|exists:sibi.adjudications,id',
            'request_type_id'        => 'nullable|integer|exists:sibi.request_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'required|integer',
            'municipality_id'        => 'required|integer',
            'parish_id'              => 'required|integer',
            'sector_id'              => 'nullable|integer|exists:sibi.sectors,id',
            'neighborhood_id'        => 'nullable|integer|exists:sibi.neighborhoods,id',
            'manzana'                => 'nullable|string|max:50',
            'sector_text'            => 'nullable|string|max:100',
            'parcela'                => 'nullable|string|max:50',
            'urb_o_sector'           => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        // Validar geografía contra `ambiente`
        $stateExists = State::where('id', $httpRequest->state_id)
            ->where('status', self::ACTIVE)
            ->exists();

        $munExists = Municipality::where('id', $httpRequest->municipality_id)
            ->where('state_id', $httpRequest->state_id)
            ->exists();

        $parishExists = Parish::where('id', $httpRequest->parish_id)
            ->where('municipality_id', $httpRequest->municipality_id)
            ->exists();

        if (! $stateExists || ! $munExists || ! $parishExists) {
            return $this->returnOne('La ubicación seleccionada no es válida.', 422, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $data = $validator->validated();

            // Generar número de solicitud
            $data['request_number'] = $this->generateRequestNumber('urban');

            $request = Request::create($data);

            // Estado inicial del expediente: "Solicitud Recibida"
            DB::connection('sibi')->table('request_statuses')->insert([
                'request_number' => $request->request_number,
                'status_id'      => 1,
                'date'           => now(),
                'observation'    => 'Solicitud recibida.',
            ]);

            DB::connection('sibi')->commit();

            // Adjuntar ubicación al response
            $this->attachLocation(collect([$request]));

            return $this->returnOne('Solicitud registrada correctamente.', 201, $request);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al registrar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * GET /api/sibi/requests/{request_number}
     */
    public function show(string $requestNumber)
    {
        $request = Request::with([
            'person.legalEntity',
            'ctu',
            'adjudication',
            'regularizationType',
            'requestType',
            'sector',
            'neighborhood',
            'requestStatuses.status',
            'adjudicators.person',
            'families.familyPerson',
        ])->find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $this->attachLocation(collect([$request]));

        return $this->returnOne('Solicitud obtenida.', 200, $request);
    }

    /**
     * PUT /api/sibi/requests/{request_number}
     */
    public function update(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'date'                   => 'sometimes|date',
            'ctu_id'                 => 'nullable|integer|exists:sibi.ctus,id',
            'regularization_type_id' => 'nullable|integer|exists:sibi.regularization_types,id',
            'adjudication_id'        => 'nullable|integer|exists:sibi.adjudications,id',
            'request_type_id'        => 'nullable|integer|exists:sibi.request_types,id',
            'notes'                  => 'nullable|string|max:2000',
            'state_id'               => 'sometimes|integer',
            'municipality_id'        => 'sometimes|integer',
            'parish_id'              => 'sometimes|integer',
            'sector_id'              => 'nullable|integer|exists:sibi.sectors,id',
            'neighborhood_id'        => 'nullable|integer|exists:sibi.neighborhoods,id',
            'manzana'                => 'nullable|string|max:50',
            'sector_text'            => 'nullable|string|max:100',
            'parcela'                => 'nullable|string|max:50',
            'urb_o_sector'           => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        // Si cambia la ubicación geográfica, validar de nuevo
        if ($httpRequest->filled('state_id') || $httpRequest->filled('municipality_id') || $httpRequest->filled('parish_id')) {
            $stateId        = $httpRequest->state_id ?? $request->state_id;
            $municipalityId = $httpRequest->municipality_id ?? $request->municipality_id;
            $parishId       = $httpRequest->parish_id ?? $request->parish_id;

            $stateExists = State::where('id', $stateId)->where('status', self::ACTIVE)->exists();
            $munExists   = Municipality::where('id', $municipalityId)->where('state_id', $stateId)->exists();
            $parishExists = Parish::where('id', $parishId)->where('municipality_id', $municipalityId)->exists();

            if (! $stateExists || ! $munExists || ! $parishExists) {
                return $this->returnOne('La ubicación seleccionada no es válida.', 422, null);
            }
        }

        $request->update($validator->validated());

        $this->attachLocation(collect([$request]));

        return $this->returnOne('Solicitud actualizada correctamente.', 200, $request->fresh());
    }

    /**
     * DELETE /api/sibi/requests/{request_number}
     */
    public function destroy(string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            // Eliminar dependencias (por si no hay ON DELETE CASCADE)
            DB::connection('sibi')->table('request_statuses')->where('request_number', $requestNumber)->delete();
            DB::connection('sibi')->table('adjudicators')->where('request_number', $requestNumber)->delete();
            DB::connection('sibi')->table('families')->where('request_number', $requestNumber)->delete();

            $request->delete();

            DB::connection('sibi')->commit();

            return $this->returnOne('Solicitud eliminada correctamente.', 200, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al eliminar la solicitud.', 500, $e->getMessage());
        }
    }

    /**
     * Genera el número de solicitud.
     * Formato: {año}{prefijo}{consecutivo} → 2026SU0001
     */
    protected function generateRequestNumber(string $type = 'urban'): string
    {
        $prefixes = [
            'urban' => 'SU',
            'rural' => 'SR',
        ];

        $year   = now()->format('Y');
        $suffix = $prefixes[$type] ?? 'SU';
        $prefix = $year . $suffix;   // → "2026SU"

        $last = Request::where('request_number', 'like', "{$prefix}%")
            ->orderByDesc('request_number')
            ->lockForUpdate()
            ->first();

        $consecutive = 1;

        if ($last) {
            $num = (int) substr($last->request_number, strlen($prefix));
            $consecutive = $num + 1;
        }

        return $prefix . str_pad($consecutive, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Adjunta nombres de estado/municipio/parroquia desde `ambiente`.
     */
    protected function attachLocation($collection): void
    {
        if ($collection->isEmpty()) return;

        $states = State::whereIn('id', $collection->pluck('state_id')->filter()->unique())
            ->pluck('name', 'id');

        $municipalities = Municipality::whereIn('id', $collection->pluck('municipality_id')->filter()->unique())
            ->pluck('name', 'id');

        $parishes = Parish::whereIn('id', $collection->pluck('parish_id')->filter()->unique())
            ->pluck('name', 'id');

        $collection->transform(function ($item) use ($states, $municipalities, $parishes) {
            $item->state_name        = $states[$item->state_id] ?? null;
            $item->municipality_name = $municipalities[$item->municipality_id] ?? null;
            $item->parish_name       = $parishes[$item->parish_id] ?? null;
            return $item;
        });
    }
}