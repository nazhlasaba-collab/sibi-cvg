<?php

namespace App\Http\Controllers;

use App\Models\Status;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Validator;

class StatusController extends ApiController
{
    public function index(HttpRequest $http)
    {
        $query = Status::query()->orderBy('id');

        if ($http->boolean('only_active')) {
            $query->where('is_active', true);
        }

        $data = $query->get()->map(fn (Status $status) => $this->payload($status));

        return $this->returnOne('Estatus obtenidos.', 200, $data);
    }

    public function show(int $id)
    {
        $status = Status::find($id);
        if (! $status) {
            return $this->returnOne('Estatus no encontrado.', 404, null);
        }

        return $this->returnOne('Estatus obtenido.', 200, $this->payload($status));
    }

    public function store(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), [
            'name' => ['required', 'string', 'max:70'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        if ($this->nameTaken($http->name)) {
            return $this->returnOne('Ya existe un estatus con ese nombre.', 409, null);
        }

        $status = Status::create([
            'name' => $http->name,
            'is_active' => $http->exists('is_active') ? $http->boolean('is_active') : true,
        ]);

        return $this->returnOne('Estatus registrado correctamente.', 201, $this->payload($status));
    }

    public function update(HttpRequest $http, int $id)
    {
        $status = Status::find($id);
        if (! $status) {
            return $this->returnOne('Estatus no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:70'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        if (isset($data['name']) && $this->nameTaken($data['name'], $status->id)) {
            return $this->returnOne('Ya existe un estatus con ese nombre.', 409, null);
        }

        $status->update($data);

        return $this->returnOne('Estatus actualizado correctamente.', 200, $this->payload($status->fresh()));
    }

    private function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        return Status::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function payload(Status $status): array
    {
        return [
            'id' => $status->id,
            'name' => $status->name,
            'is_active' => (bool) $status->is_active,
        ];
    }
}
