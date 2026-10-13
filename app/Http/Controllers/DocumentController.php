<?php

namespace App\Http\Controllers;

use App\Models\Request;
use App\Models\Attachment;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class DocumentController extends ApiController
{
    /**
     * GET /api/sibi/requests/{request_number}/documents
     * Lista los documentos asociados a una solicitud.
     */
    public function indexByRequest(string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Solicitud no encontrada.', 404, null);
        }

        $documents = Attachment::where('attachmentable_type', Request::class)
            ->where('attachmentable_id', $request->request_number)
            ->orderByDesc('created_at')
            ->get();

        return $this->returnOne('Documentos obtenidos.', 200, $documents);
    }

    /**
     * GET /api/sibi/documents/{id}
     * Muestra un documento específico.
     */
    public function show(int $id)
    {
        $document = Attachment::find($id);

        if (! $document) {
            return $this->returnOne('Documento no encontrado.', 404, null);
        }

        return $this->returnOne('Documento obtenido.', 200, $document);
    }

    /**
     * POST /api/sibi/requests/{request_number}/documents
     * Sube un documento y lo asocia a la solicitud.
     */
    public function storeForRequest(HttpRequest $httpRequest, string $requestNumber)
    {
        $request = Request::find($requestNumber);

        if (! $request) {
            return $this->returnOne('Debe registrar la solicitud antes de subir documentos.', 400, null);
        }

        if (! $request->hasApplicant()) {
            return $this->returnOne('Debe registrar el solicitante antes de subir documentos.', 400, null);
        }

        $validator = Validator::make($httpRequest->all(), [
            'file'      => 'required|file|max:10240', // 10 MB
            'real_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne('Errores de validación.', 422, $validator->errors());
        }

        DB::connection('sibi')->beginTransaction();

        try {
            $file = $httpRequest->file('file');

            // Guarda el archivo en storage/app/public/documents/{request_number}/
            $path = $file->store("documents/{$requestNumber}", 'public');

            $attachment = Attachment::create([
                'url'                => Storage::disk('public')->url($path),
                'file_name'          => $file->hashName(),
                'file_extension'     => $file->getClientOriginalExtension(),
                'real_name'          => $httpRequest->real_name ?? $file->getClientOriginalName(),
                'attachmentable_id'  => $request->request_number,
                'attachmentable_type'=> Request::class,
            ]);

            // Registrar estado
            $request->requestStatuses()->create([
                'request_number' => $request->request_number,
                'status_id'      => 3, // "Documento cargado"
                'date'           => now(),
                'observation'    => 'Documento cargado: ' . $attachment->real_name,
            ]);

            DB::connection('sibi')->commit();

            return $this->returnOne('Documento cargado correctamente.', 201, $attachment);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al cargar el documento.', 500, $e->getMessage());
        }
    }

    /**
     * DELETE /api/sibi/documents/{id}
     * Elimina un documento.
     */
    public function destroy(int $id)
    {
        $document = Attachment::find($id);

        if (! $document) {
            return $this->returnOne('Documento no encontrado.', 404, null);
        }

        DB::connection('sibi')->beginTransaction();

        try {
            // Elimina el archivo físico si existe
            $path = str_replace(Storage::disk('public')->url(''), '', $document->url);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            $document->delete();

            DB::connection('sibi')->commit();

            return $this->returnOne('Documento eliminado correctamente.', 200, null);

        } catch (\Throwable $e) {
            DB::connection('sibi')->rollBack();
            return $this->returnOne('Error al eliminar el documento.', 500, $e->getMessage());
        }
    }
}