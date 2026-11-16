<?php

namespace App\Http\Controllers;

use App\Models\DocumentFormat;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DocumentFormatController extends ApiController
{
    public function index(HttpRequest $http)
    {
        $query = DocumentFormat::query()->orderBy('format_id');

        if ($type = $this->typeCode($http->input('format_type', $http->input('type')))) {
            $query->where('format_type', $type);
        }
        if ($form = $this->formCode($http->input('form'))) {
            $query->where('form', $form);
        }
        if ($status = $this->statusCode($http->input('status', $http->input('estado')))) {
            $query->where('status', $status);
        }

        $data = $query->get([
            'format_id', 'start_date', 'update_date', 'format_type', 'status', 'form',
        ])->map(fn (DocumentFormat $format) => $this->payload($format));

        return $this->returnOne('Formatos obtenidos.', 200, $data);
    }

    public function show(int $id)
    {
        $format = DocumentFormat::find($id);
        if (! $format) {
            return $this->returnOne('Formato no encontrado.', 404, null);
        }

        return $this->returnOne('Formato obtenido.', 200, $this->payload($format, true));
    }

    public function store(HttpRequest $http)
    {
        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules());
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        $today = now()->toDateString();
        $data['status'] = $data['status'] ?? 'A';
        $data['start_date'] = $today;
        $data['update_date'] = $today;

        $format = DB::connection('sibi')->transaction(function () use ($data) {
            $format = DocumentFormat::create($data);
            $this->keepSingleActive($format);

            return $format;
        });

        return $this->returnOne('Formato registrado correctamente.', 201, $this->payload($format->fresh(), true));
    }

    public function update(HttpRequest $http, int $id)
    {
        $format = DocumentFormat::find($id);
        if (! $format) {
            return $this->returnOne('Formato no encontrado.', 404, null);
        }

        $this->normalize($http);

        $validator = Validator::make($http->all(), $this->rules(partial: true));
        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        $data = $validator->validated();
        if ($data === []) {
            return $this->returnOne('No hay datos para actualizar.', 422, null);
        }

        $data['update_date'] = now()->toDateString();

        DB::connection('sibi')->transaction(function () use ($format, $data) {
            $format->update($data);
            $this->keepSingleActive($format->fresh());
        });

        return $this->returnOne('Formato actualizado correctamente.', 200, $this->payload($format->fresh(), true));
    }

    /**
     * Solo un formato activo por tipo y forma. El resto pasa a inactivo.
     */
    private function keepSingleActive(DocumentFormat $format): void
    {
        if (strtoupper(trim((string) $format->status)) !== 'A') {
            return;
        }

        DocumentFormat::query()
            ->where('format_type', $format->format_type)
            ->where('form', $format->form)
            ->where('format_id', '!=', $format->format_id)
            ->where('status', 'A')
            ->update([
                'status' => 'I',
                'update_date' => now()->toDateString(),
            ]);
    }

    private function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'paragraph'   => [$required, 'string'],
            'format_type' => [$required, 'in:U,R,A'],
            'form'        => [$required, 'in:S,P'],
            'status'      => ['sometimes', 'in:A,I'],
        ];
    }

    private function normalize(HttpRequest $http): void
    {
        $merged = [];

        $type = $http->input('format_type', $http->input('type', $http->input('tipo')));
        if ($type !== null) {
            $merged['format_type'] = $this->typeCode($type) ?? $type;
        }

        $form = $http->input('form', $http->input('forma'));
        if ($form !== null) {
            $merged['form'] = $this->formCode($form) ?? $form;
        }

        $status = $http->input('status', $http->input('estado'));
        if ($status !== null) {
            $merged['status'] = $this->statusCode($status) ?? $status;
        }

        $paragraph = $http->input('paragraph', $http->input('document', $http->input('texto')));
        if ($paragraph !== null) {
            $merged['paragraph'] = $paragraph;
        }

        if ($merged !== []) {
            $http->merge($merged);
        }
    }

    private function payload(DocumentFormat $format, bool $withText = false): array
    {
        $type = strtoupper(trim((string) $format->format_type));
        $form = strtoupper(trim((string) $format->form));
        $status = strtoupper(trim((string) $format->status));

        $data = [
            'id'                 => $format->format_id,
            'start_date'         => optional($format->start_date)->format('Y-m-d'),
            'update_date'        => optional($format->update_date)->format('Y-m-d'),
            'format_type'        => $type,
            'format_type_label'  => match ($type) {
                'U' => 'Urbano',
                'R' => 'Rural',
                'A' => 'Aclaratorio',
                default => $type,
            },
            'form'               => $form,
            'form_label'         => $form === 'P' ? 'Plural' : 'Singular',
            'status'             => $status === 'A' ? 'active' : 'inactive',
            'status_label'       => $status === 'A' ? 'Activo' : 'Inactivo',
        ];

        if ($withText) {
            $data['paragraph'] = $format->paragraph;
        }

        return $data;
    }

    private function typeCode(mixed $value): ?string
    {
        return match (mb_strtoupper(trim((string) $value))) {
            'U', 'URBANO' => 'U',
            'R', 'RURAL' => 'R',
            'A', 'ACLARATORIO' => 'A',
            default => null,
        };
    }

    private function formCode(mixed $value): ?string
    {
        return match (mb_strtoupper(trim((string) $value))) {
            'S', 'SINGULAR' => 'S',
            'P', 'PLURAL' => 'P',
            default => null,
        };
    }

    private function statusCode(mixed $value): ?string
    {
        return match (mb_strtolower(trim((string) $value))) {
            'a', 'activo', 'active' => 'A',
            'i', 'inactivo', 'inactive' => 'I',
            default => null,
        };
    }
}
