<?php

namespace App\Http\Controllers;

use App\Models\Ctu;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Validator;

class CtuController extends ApiController
{
    public function index()
    {
        $ctus = Ctu::query()->orderBy('name')->get();

        return $this->returnOne('CTU obtenidos.', 200, $ctus);
    }

    public function show(int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        return $this->returnOne('CTU obtenido.', 200, $ctu);
    }

    public function store(HttpRequest $http)
    {
        $validator = Validator::make($http->all(), $this->rules());

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $data['status'] = $data['status'] ?? self::ACTIVE;
        $data['registration_order'] = $data['registration_order'] ?? 0;

        $ctu = Ctu::create($data);

        return $this->returnOne('CTU registrado correctamente.', 201, $ctu);
    }

    public function update(HttpRequest $http, int $id)
    {
        $ctu = Ctu::find($id);
        if (! $ctu) {
            return $this->returnOne('CTU no encontrado.', 404, null);
        }

        $validator = Validator::make($http->all(), $this->rules($ctu->id, partial: true));

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $ctu->update($data);

        return $this->returnOne('CTU actualizado correctamente.', 200, $ctu->fresh());
    }

    protected function rules(?int $ignoreId = null, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $codeUnique = 'unique:sibi.ctus,partner_code';
        if ($ignoreId) {
            $codeUnique .= ',' . $ignoreId;
        }

        return [
            'partner_code'             => [$required, 'string', 'max:10', $codeUnique],
            'name'                     => [$required, 'string', 'max:50'],
            'representative_name'      => ['nullable', 'string', 'max:40'],
            'representative_id_prefix' => ['nullable', 'string', 'max:1'],
            'representative_id'        => ['nullable', 'string', 'max:11'],
            'position'                 => ['nullable', 'string', 'max:20'],
            'phone'                    => ['nullable', 'string', 'max:50'],
            'installment_count'        => ['nullable', 'integer', 'min:0'],
            'registration_number'      => ['nullable', 'string', 'max:10'],
            'protocol'                 => ['nullable', 'string', 'max:60'],
            'office'                   => ['nullable', 'string', 'max:50'],
            'year'                     => ['nullable', 'string', 'max:4'],
            'registration_date'        => ['nullable', 'date'],
            'registration_order'       => ['nullable', 'integer', 'min:0'],
            'quarter'                  => ['nullable', 'string', 'max:40'],
            'status'                   => ['sometimes', 'in:active,inactive'],
        ];
    }
}
