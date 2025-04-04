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
use App\Models\System;
use Illuminate\Support\Facades\Validator;

class SystemController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/systems",
     * summary="Listado de sistemas",
     * description="Lista todos los sistemas registrados",
     * operationId="systems.index",
     * tags={"Sistemas"},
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *           @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          )
     *      ),
    *   )
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $systems = System::query();
        if (request()->has('return_fields')) {
            $systems = $systems->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $systems = $this->withSearch($systems, ['nombre']);
        }

        if (request()->filled('status')) {
            $systems = $this->withStatus($systems, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $systems = $this->withSort($systems, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($systems->with('suite', 'users')->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);


    }

    /**
     * @OA\Get(
     * path="/api/v1/systems/{system}",
     * summary="Ver un sistema",
     * description="Retorna un sistema en específico",
     * operationId="systems.show",
     * tags={"Sistemas"},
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     * @OA\Property(
     *       property="users",
     *       type="object",
     *   ),
     * @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          )
     *   )
     *       )
     *    ), @OA\Response(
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
        $system = System::query();
        if (request()->has('return_fields')) {
            $system = $system->select(explode(',', request()->return_fields));
        }

        $system->where('id', $id);

        if (is_null($system->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $system->with('suite', 'users')->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/systems",
     * summary="Guardar un sistema",
     * description="Almacena en la base de datos un nuevo sistema",
     * operationId="systems.store",
     * tags={"Sistemas"},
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
     *    description="Datos del sistema",
     *    @OA\JsonContent(
     *       required={"nombre","servidor","servidor_bd"},
     *       @OA\Property(property="nombre", type="string", example="Nomina"),
     *       @OA\Property(property="servidor", type="string", example="Pzo.cvg.gob.ve"),
     *       @OA\Property(property="ubicacion_sist", type="string", example="www/html/prueba"),
     *       @OA\Property(property="servidor_bd", type="string", example="PzoBD.cvg.gob.ve"),
     *       @OA\Property(property="ubicacion_bd", type="string", example="nomina_bd"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Sistema agregado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Sistema agregado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     * @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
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
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|unique:ambiente.systems|max:255',
            'servidor' => 'required|max:255',
            'ubicacion_sist' => 'max:255',
            'servidor_bd' => 'required|max:255',
            'suite_id' => 'int|required|max:255',
            'ubicacion_bd' => 'max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $system = System::create([
            'nombre' => $request->nombre,
            'servidor' => $request->servidor,
            'ubicacion_sist' => $request->ubicacion_sist,
            'servidor_bd' => $request->servidor_bd,
            'ubicacion_bd' => $request->ubicacion_bd,
            'suite_id' => $request->suite_id,
            'name_user_updated' => auth()->user()->name
        ]);

        return $this->returnOne("Sistema agregado con éxito.", 201, $system);
    }
    /**
     * @OA\Put(
     * path="/api/v1/systems/{system}",
     * summary="Actualizar un sistema",
     * description="Actualiza un sistema en específico",
     * operationId="systems.update",
     * tags={"Sistemas"},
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
     *    description="Datos del sistema",
     *    @OA\JsonContent(
     *       required={"nombre","servidor","ubicacion_sist","servidor_bd","ubicacion_bd"},
     *       @OA\Property(property="nombre", type="string", example="Nomina"),
     *       @OA\Property(property="servidor", type="string", example="Pzo.cvg.gob.ve"),
     *       @OA\Property(property="ubicacion_sist", type="string", example="www/html/prueba"),
     *       @OA\Property(property="servidor_bd", type="string", example="PzoBD.cvg.gob.ve"),
     *       @OA\Property(property="ubicacion_bd", type="string", example="nomina_bd"),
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *          @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *          @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function update(Request $request, System $system)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'unique:ambiente.systems,nombre,'.$system->id.'|max:255',
            'servidor' => 'max:255',
            'ubicacion_sist' => 'max:255',
            'servidor_bd' => 'max:255',
            'ubicacion_bd' => 'max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        if ($request->has('nombre') && $request->filled('nombre')) {
            $system->nombre = $request->nombre;
        }
        if ($request->has('servidor') && $request->filled('servidor')) {
            $system->servidor = $request->servidor;
        }
        if ($request->has('ubicacion_sist') && $request->filled('ubicacion_sist')) {
            $system->ubicacion_sist = $request->ubicacion_sist;
        }
        if ($request->has('servidor_bd') && $request->filled('servidor_bd')) {
            $system->servidor_bd = $request->servidor_bd;
        }
        if ($request->has('ubicacion_bd') && $request->filled('ubicacion_bd')) {
            $system->ubicacion_bd = $request->ubicacion_bd;
        }
        if ($request->has('suite_id') && $request->filled('suite_id')) {
            $system->suite_id = $request->suite_id;
        }
        $system->name_user_updated = auth()->user()->name;
        if (!$system->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $system);
        }
        $system->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $system);
    }

    /**
     * @OA\Put(
     * path="/api/v1/systems/{system}/status_change",
     * summary="Actualizar status de un sistema",
     * description="Actualiza el status de un sistema en específico (activo/inactivo)",
     * operationId="systems.status_change",
     * tags={"Sistemas"},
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
     *    description="Datos del sistema",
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
     *           @OA\Property(property="servidor", type="string"),
     *           @OA\Property(property="ubicacion_sist", type="string"),
     *           @OA\Property(property="servidor_bd", type="string"),
     *           @OA\Property(property="ubicacion_bd", type="string"),
     *          @OA\Property(
     *              property="suite",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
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
     *           @OA\Property(property="status", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function status_change(Request $request, System $system)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        $system->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $system->name_user_updated = auth()->user()->name;
        $system->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $system);
    }

    public function search()
    {
        $palabras = explode(' ', request()->search);
        $registros = DB::connection('ambiente')->table('systems')->where('nombre', 'ILIKE', '%' . request()->search . '%')
                ->orWhere('descripcion', 'ILIKE', '%' . request()->search .'%')
                ->orWhere('name_user_updated', 'ILIKE', '%' . request()->search .'%');
        foreach ($palabras as $palabra) {
            if (strlen($palabra) > 3) {
                $registros = $registros->orWhere('nombre', 'ILIKE', "%$palabra%");
                $registros = $registros->orWhere('descripcion', 'ILIKE', "%$palabra%");
                $registros = $registros->orWhere('name_user_updated', 'ILIKE', "%$palabra%");
            }
        }

        return $this->returnMany("Consulta realizada con éxito.", 200, $registros->orderBy('id', (request()->has('order') ? request()->order : 'ASC'))->get());
    }

}
