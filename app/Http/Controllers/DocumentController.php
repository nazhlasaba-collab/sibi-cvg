<?php
/*
 * Creado por: Jesús Ruíz
 * Email: jesuspadovany@gmail.com
 * Fecha de Creación: 25/05/2021
 * Colaboradores: Daniel Ruza, Alexander Matson
*/

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Document;
use App\Models\Person;

class DocumentController extends ApiController
{
    /**
      * @OA\Get(
      * path="/api/v1/documents",
      * summary="Listado documentos",
      * description="Lista todas los documentos registrados",
      * operationId="documents.index",
      * tags={"Document"},
      *@OA\Parameter(
      *         name="system_id",
      *         in="header",
      *         description="Es el id al sistema que intenta ingresar",
      *         @OA\Schema(
      *             type="string"
      *        )
      *    ),
      *@OA\Parameter(
         *         name="Authorization",
         *         in="header",
         *         required=true,
         *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
         *         @OA\Schema(
         *             type="string"
         *        )
         *    ),
      * @OA\Response(
      *    response=200,
      *    description="Consulta realizada con éxito",
      *    @OA\JsonContent(
      *       @OA\Property(property="message", type="string", example="Consulta realizada con éxito"),
      *       @OA\Property(property="code", type="integer", example="200"),
      *   @OA\Property(
      *       property="data",
      *       type="array",
      *       @OA\Items(
      *           @OA\Property(property="id", type="integer"),
      *           @OA\Property(property="numero", type="string"),
      *           @OA\Property(property="documentable_type", type="string"),
      *           @OA\Property(property="documentable_id", type="integer"),
      *           @OA\Property(property="status", type="string"),
      *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
      *      ),
     *   )
      *       )
      *    ),
      *)
      */
    public function index()
    {

        $documents = Document::query();
        if (request()->has('return_fields')) {
            $documents = $documents->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $documents = $this->withSearch($documents, ['numero']);
        }

        if (request()->filled('status')) {
            $documents = $this->withStatus($documents, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $documents = $this->withSort($documents, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($documents->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }

    /**
     * @OA\Get(
     * path="/api/v1/documents/{document}",
     * summary="Ver un documento",
     * description="Retorna un documento en específico",
     * operationId="documents.show",
     * tags={"Documents"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
        *         name="Authorization",
        *         in="header",
        *         required=true,
        *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
        *         @OA\Schema(
        *             type="string"
        *        )
        *    ),
     * @OA\Response(
     *    response=200,
     *    description="Consulta realizada con éxito",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Consulta realizada con éxito"),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     * @OA\Response(
     *    response=404,
     *    description="Consulta no encontrada.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Consulta no encontrada."),
     *       @OA\Property(property="code", type="integer", example="404"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *   )
     *       )
     *    )
     *)
     *)
     */
    public function show($id)
    {
        $document = Document::query();
        if (request()->has('return_fields')) {
            $document = $document->select(explode(',', request()->return_fields));
        }

        $document->where('id', $id);

        if (is_null($document->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $document->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/documents",
     * summary="Guardar un documento",
     * description="Almacena en la base de datos un nuevo documento",
     * operationId="documents.store",
     * tags={"Documents"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
        *         name="Authorization",
        *         in="header",
        *         required=true,
        *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
        *         @OA\Schema(
        *             type="string"
        *        )
        *    ),
     * @OA\RequestBody(
     *    required=true,
     *    description="Datos del documento",
     *    @OA\JsonContent(
     *       required={"numero","contenido"},
     *       @OA\Property(property="numero", type="string", example="Contratado"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Registro actualizado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Registro actualizado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     * @OA\Response(
     *    response=400,
     *    description="Error al crear el registro.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al crear el registro."),
     *       @OA\Property(property="code", type="integer", example="400"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'numero' => 'required|unique:rrhh.documents|max:255',
            'documentable_id' => 'required|max:255',
            'documentable_type' => 'required|max:255',
            'contenido' => 'required|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $document = Document::create([
            'numero' => $request->numero,
            'contenido' => json_encode($request->contenido),
            'documentable_id' => $request->documentable_id,
            'document_template_id' => $request->document_template_id,
            'documentable_type' => (strcasecmp($request->documentable_type, "person") == 0) ? Person::class : null,
            'name_user_updated' => auth()->user()->name
        ]);

        return $this->returnOne("Registro actualizado con éxito.", 201, $document);
    }
    /**
     * @OA\Put(
     * path="/api/v1/documents/{document}",
     * summary="Actualizar un documento",
     * description="Actualiza un documento en específico",
     * operationId="documents.update",
     * tags={"Documents"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
        *         name="Authorization",
        *         in="header",
        *         required=true,
        *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
        *         @OA\Schema(
        *             type="string"
        *        )
        *    ),
     * @OA\RequestBody(
     *    required=true,
     *    description="Datos del documento",
     *    @OA\JsonContent(
     *       required={"numero","contenido"},
     *       @OA\Property(property="numero", type="string", example="Fijo - tiempo completo"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Registro actualizado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Registro actualizado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     *@OA\Response(
     *    response=202,
     *    description="No se realizó ningún cambio, por favor envíe el valor del campo distinto al que se encuentra almacenado.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="No se realizó ningún cambio, por favor envíe el valor del campo distinto al que se encuentra almacenado."),
     *       @OA\Property(property="code", type="integer", example="202"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al actualizar el registro.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al actualizar el registro."),
     *       @OA\Property(property="code", type="integer", example="400"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *   )
     *       )
     *    )
     *)
     */
    public function update(Request $request, Document $document)
    {
        $validator = Validator::make($request->all(), [
            'numero' => 'unique:rrhh.documents,numero,'.$document->id.'|max:255',
            'documentable_id' => 'max:255',
            'documentable_type' => 'max:255',
            'contenido' => 'max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al actualizar el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }
        if ($request->has('numero') && $request->filled('numero')) {
            $document->numero = $request->numero;
        }
        if ($request->has('contenido') && $request->filled('contenido')) {
            $document->contenido = json_encode($request->contenido);
        }
        if ($request->has('documentable_id') && $request->filled('documentable_id')) {
            $document->documentable_id = $request->documentable_id;
        }
        if ($request->has('document_template_id') && $request->filled('document_template_id')) {
            $document->document_template_id = $request->document_template_id;
        }
        if ($request->has('documentable_type') && $request->filled('documentable_type')) {
            $document->documentable_type = (strcasecmp($request->documentable_type, "person") == 0) ? Person::class : null;
        }
        if (!$document->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $document);
        }
        $document->name_user_updated = auth()->user()->name;
        $document->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $document);
    }

    /**
     * @OA\Put(
     * path="/api/v1/documents/{document}/status_change",
     * summary="Actualizar status de un documento",
     * description="Actualiza el status de un documento en específico (activo/inactivo)",
     * operationId="documents.status_change",
     * tags={"Documents"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
        *         name="Authorization",
        *         in="header",
        *         required=true,
        *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
        *         @OA\Schema(
        *             type="string"
        *        )
        *    ),
     * @OA\RequestBody(
     *    required=true,
     *    description="Datos del documento",
     *    @OA\JsonContent(
     *       required={"status"},
     *       @OA\Property(property="status", type="boolean", example="True"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Registro actualizado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Registro actualizado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="numero", type="string"),
     *           @OA\Property(property="documentable_type", type="string"),
     *           @OA\Property(property="documentable_id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="contenido",type="array", @OA\Items(@OA\Property(property="fecha_exp", type="string"),@OA\Property(property="sexo", type="string"))),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al actualizar el registro.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al actualizar el registro."),
     *       @OA\Property(property="code", type="integer", example="400"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="status", type="boolean"),
     *   )
     *       )
     *    )
     *)
     */
    public function status_change(Request $request, Document $document)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        $document->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $document->name_user_updated = auth()->user()->name;
        $document->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $document);
    }

}
