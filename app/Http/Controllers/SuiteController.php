<?php
/*
 * Creado por: Jesús Ruíz
 * Email: jesuspadovany@gmail.com
 * Fecha de Creación: 25/05/2021
 * Colaboradores: Daniel Ruza, Alexander Matson
*/

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Suite;

class SuiteController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/suites",
     * summary="Listado de suites",
     * description="Lista todos las suites registrados",
     * operationId="suites.index",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *      ),
    *   ),
    *@OA\Property(
     *       property="systems",
     *       type="object",
     *   )
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $suites = Suite::query();

        if (request()->has('return_fields')) {
            $suites = $suites->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $suites = $this->withSearch($suites, ['nombre', 'descripcion']);
        }

        if (request()->filled('status')) {
            $suites = $this->withStatus($suites, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $suites = $this->withSort($suites, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($suites->with('systems')->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);

    }


    /**
     * @OA\Get(
     * path="/api/v1/suites/{suite}",
     * summary="Ver una suite",
     * description="Retorna una suite en específico",
     * operationId="suites.show",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   ),
     * @OA\Property(
     *       property="systems",
     *       type="object",
     *   ),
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
        $suite = Suite::query();
        if (request()->has('return_fields')) {
            $suite = $suite->select(explode(',', request()->return_fields));
        }

        $suite->where('id', $id);

        if (is_null($suite->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $suite->with('systems')->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/suites",
     * summary="Guardar una suite",
     * description="Almacena en la base de datos una nueva suite",
     * operationId="suites.store",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *    description="Datos de la suite",
     *    @OA\JsonContent(
     *       required={"nombre","descripcion"},
     *       @OA\Property(property="nombre", type="string", example="Salto Ángel"),
     *       @OA\Property(property="descripcion", type="string", example="Sistemas relacionados con RRHH"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Suite agregada con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Suite agregada con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   ),
     * @OA\Property(
     *       property="systems",
     *       type="object",
     *   ),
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|unique:ambiente.suites|max:255',
            'descripcion' => 'required|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $suite = Suite::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'name_user_updated' => auth()->user()->name,
        ]);

        return $this->returnOne("Registro agregado con éxito.", 201, $suite);
    }
    /**
     * @OA\Put(
     * path="/api/v1/suites/{suite}",
     * summary="Actualizar una suite",
     * description="Actualiza una suite en específico",
     * operationId="suites.update",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *    description="Datos de la suite",
     *    @OA\JsonContent(
     *       required={"nombre","descripcion"},
     *       @OA\Property(property="nombre", type="string", example="Salto Ángel"),
     *       @OA\Property(property="descripcion", type="string", example="Sistemas relacionados con RRHH"),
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     * @OA\Response(
     *    response=202,
     *    description="No se realizó ningún cambio, por favor envíe el valor del campo distinto al que se encuentra almacenado.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="No se realizó ningún cambio, por favor envíe el valor del campo distinto al que se encuentra almacenado."),
     *       @OA\Property(property="code", type="integer", example="202"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function update(Request $request, Suite $suite)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'unique:ambiente.suites,nombre,'.$suite->id.'|max:255',
            'descripcion' => 'max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        if ($request->has('nombre') && $request->filled('nombre')) {
            $suite->nombre = $request->nombre;
        }
        if ($request->has('descripcion') && $request->filled('descripcion')) {
            $suite->descripcion = $request->descripcion;
        }

        if (!$suite->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $suite);
        }

        $suite->name_user_updated = auth()->user()->name;
        $suite->update();

        if ($suite->wasChanged()) {

            return $this->returnOne("Registro actualizado con éxito.", 200, $suite);
        }
    }

    /**
     * @OA\Put(
     * path="/api/v1/suites/{suite}/status_change",
     * summary="Actualizar status de una suite",
     * description="Actualiza el status de una suite en específico (activo/inactivo)",
     * operationId="suites.status_change",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *    description="Datos de la suite",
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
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
    public function status_change(Request $request, Suite $suite)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al actualizar el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }
        $suite->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $suite->name_user_updated = auth()->user()->name;
        $suite->update();
        return response()->json([
            'message' => "Registro actualizado con éxito.",
            'code' => 200,
            'data' => $suite,
        ]);
    }

    /**
     * @OA\Delete(
     * path="/api/v1/suites/{suite}/",
     * summary="Eliminar una suite",
     * description="Elimina una suite si no tiene alguna relación",
     * operationId="suites.delete",
     * tags={"Suites"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     * @OA\Parameter(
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
     *    description="Registro eliminado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Registro eliminado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al eliminar el registro, tiene entidades asociadas.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al eliminar el registro, tiene entidades asociadas."),
     *       @OA\Property(property="code", type="integer", example="400"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="descripcion", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   ),
     *       )
     *    )
     *)
     */
    public function delete(Suite $suite)
    {
        if (is_null($suite->systems)) {
            $suite->delete();
            return response()->json([
                'message' => "Registro eliminado con éxito.",
                'code' => 200,
                'data' => $suite,
            ]);
        }
        return response()->json([
            'message' => "Error al eliminar el registro, tiene entidades asociadas.",
            'code' => 500,
            'data' => $suite,
        ]);
    }

    public function search()
    {
        $palabras = explode(' ', request()->search);
        $registros = DB::connection('ambiente')->table('suites')->where('nombre', 'ILIKE', '%' . request()->search . '%')
                                        ->orWhere('descripcion', 'ILIKE', '%' . request()->search .'%');
        foreach ($palabras as $palabra) {
            if (strlen($palabra) > 3) {
                $registros = $registros->orWhere('nombre', 'ILIKE', "%$palabra%");
                $registros = $registros->orWhere('descripcion', 'ILIKE', "%$palabra%");
            }
        }

        return $this->returnMany("Consulta realizada con éxito.", 200, $registros->orderBy('id', (request()->has('order') ? request()->order : 'ASC'))->get());
    }
}
