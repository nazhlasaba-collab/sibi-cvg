<?php
/*
 * Creado por: Jesús Ruíz
 * Email: jesuspadovany@gmail.com
 * Fecha de Creación: 25/05/2021
 * Colaboradores: Daniel Ruza, Alexander Matson
*/

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\SystemUser;
use App\Models\System;
use App\Models\User;
use App\Models\InterfaceSetting;

class SystemUserController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/system_user",
     * summary="Listado de asignaciones de sistemas",
     * description="Lista todos las asignaciones de sistemas registrados",
     * operationId="system_user.index",
     * tags={"Systems Users"},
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
     * @OA\Parameter(
     *         name="system",
     *         in="query",
     *         required=false,
     *         description="Es el id al sistema con el que se va a filtrar la información",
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
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *           @OA\Property(
     *              property="system",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
    * @OA\Property(
     *              property="user",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="is_admin", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
       *           @OA\Property(property="created_at", type="string"),
       *           @OA\Property(property="updated_at", type="string"),
    *          )
     *      ),
    *   )
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $system_user = SystemUser::query();

        if (request()->has('system')) {
            $system_user = $system_user->where('system_id', request()->system);
        }

        $system_user = $system_user->with('system', 'user', 'user.interface_settings');

        return $this->returnMany("Consulta realizada con éxito.", 200, $system_user->get());

    }

    /**
     * @OA\Get(
     * path="/api/v1/system_user/{system_user}",
     * summary="Ver un usuario",
     * description="Retorna un usuario en específico",
     * operationId="system_user.show",
     * tags={"Systems Users"},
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
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *           @OA\Property(
     *              property="system",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
    * @OA\Property(
     *              property="user",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="is_admin", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
       *           @OA\Property(property="created_at", type="string"),
       *           @OA\Property(property="updated_at", type="string"),
    *          )
     *      ),
    *   )
     *       )
     *    ),
     *)

     */
    public function show($id)
    {
        $user = User::query();
        if (request()->has('return_fields')) {
            $user = $user->select(explode(',', request()->return_fields));
        }

        $user->where('id', $id);

        if (is_null($user->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $user->with('user', 'system', 'user.interface_settings')->first());
    }

    public function create()
    {
        $systems = System::all();
        $users = User::all();

        return $this->returnOne("Consulta realizada con éxito.", ['systems' => $systems, 'users' => $users]);

    }

    /**
     * @OA\Post(
     * path="/api/v1/system_user",
     * summary="Guardar una asignación de sistema",
     * description="Almacena en la base de datos una nueva asignación de sistema",
     * operationId="system_user.store",
     * tags={"Systems Users"},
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
     *    description="Datos de la asignación de sistema",
     *    @OA\JsonContent(
     *       required={"system_id","user_id",},
     *       @OA\Property(property="system_id", type="string", example="1"),
     *       @OA\Property(property="user_id", type="string", example="1"),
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
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     * @OA\Property(
     *              property="system",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="descripcion", type="string"),
     *                  @OA\Property(property="created_at", type="string"),
     *                  @OA\Property(property="updated_at", type="string"),
    *          ),
    *@OA\Property(
     *              property="user",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="is_admin", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
       *           @OA\Property(property="created_at", type="string"),
       *           @OA\Property(property="updated_at", type="string"),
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
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'system_id' => 'required',
            'user_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al crear el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }

        $system_user = SystemUser::create([
            'system_id' => $request->system_id,
            'user_id' => $request->user_id,
            'name_user_updated' => auth()->user()->name
        ]);

        $suite = (System::find($request->system_id))->suite;

        if (count(InterfaceSetting::bySystemAndUser($request->system_id, $request->user_id)->get()) == 0) {
            InterfaceSetting::create([
                'suite_id' => $suite->id,
                'user_id' => $request->user_id
            ]);
        }

        return $this->returnOne("Sistema asignado al usuario con éxito.", 201, $system_user);
    }
    /**
        * @OA\Put(
        * path="/api/v1/system_user/{system_user}/status_change",
        * summary="Actualizar status de una asignación de sistema",
        * description="Actualiza el status de una asignación de sistema en específico (activo/inactivo)",
        * operationId="system_user.status_change",
        * tags={"Systems Users"},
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
        *    description="Datos de la asignación de sistema",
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
        *           @OA\Property(property="system_id", type="string"),
        *           @OA\Property(property="user_id", type="string"),
        *           @OA\Property(property="system_id_bd", type="string"),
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
       *           @OA\Property(
        *              property="user",
        *              type="object",
       *                   @OA\Property(property="id", type="integer"),
          *           @OA\Property(property="name", type="string"),
          *           @OA\Property(property="status", type="string"),
          *           @OA\Property(property="email", type="string"),
          *           @OA\Property(property="created_at", type="string"),
          *           @OA\Property(property="updated_at", type="string"),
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
    public function status_change(Request $request, SystemUser $system_user)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }

        //$usuario = SystemUser::where('system_id', $system_user->system_id)->where('user_id', $system_user->user_id)->first();

        $system_user->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        if ($request->status) {
            $system_user->status = self::ACTIVE;
            $system_user->assignRole(self::ADMIN_SYSTEM);
        } else {
            $system_user->status = self::INACTIVE;
            $system_user->removeRole(self::ADMIN_SYSTEM);
        }

        $system_user->name_user_updated = auth()->user()->name;
        $system_user->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $system_user);
    }


    /**
     * @OA\Post(
     * path="/api/v1/system_user/assing_system_user",
     * summary="Crea la asignación entre system y user con su respectivo rol (self::ADMIN_SYSTEM)",
     * description="Crea la asignación entre system y user con su respectivo rol (self::ADMIN_SYSTEM)",
     * operationId="system_user.assing_system_user",
     * tags={"Systems Users"},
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
     *    description="Datos de la asignación de sistema",
     *    @OA\JsonContent(
     *       required={"user_id", "system_id"},
     *       @OA\Property(property="user_id", type="integer", example="1"),
     *       @OA\Property(property="system_id", type="integer", example="1"),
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
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *           @OA\Property(property="system_id_bd", type="string"),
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
    *           @OA\Property(
     *              property="user",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
       *           @OA\Property(property="created_at", type="string"),
       *           @OA\Property(property="updated_at", type="string"),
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


    public function create_system_user(Request $request, $system_id, $system_user)
    {

        if (!self::check_user_system($system_id, $system_user)) {
            $system_user = self::create_system_user_internal($system_id, $system_user);
            return $this->returnOne("Registro actualizado con éxito.", 200, $system_user);
        }

        return $this->returnOne("Este usuario ya tiene el sistema asignado.", 204, null);

    }


    private function check_user_system($system_id, $system_user)
    {
        if (SystemUser::where('system_id', $system_id)->where('user_id', $system_user)->first()) {
            return true;
        }
        return false;
    }

    private function create_system_user_internal($system_id, $user_id)
    {

        $system_user = SystemUser::create([
            'system_id' => (int) $system_id,
            'user_id' => (int) $user_id,
            'status' => 'activo',
            'name_user_updated' => auth()->user()->name
        ]);

        if (count(InterfaceSetting::bySystemAndUser((int) $system_id, (int) $user_id)->get()) == 0) {
            $suite = (System::find((int) $system_id))->suite;
            InterfaceSetting::create([
                'suite_id' => $suite->id,
                'user_id' => (int) $user_id
            ]);
        }

        $system_user->assignRole(self::ADMIN_SYSTEM);
        return $system_user;
    }
}
