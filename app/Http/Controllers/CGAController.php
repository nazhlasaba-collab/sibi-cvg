<?php
/*
 * Creado por: Jesús Ruíz
 * Email: jesuspadovany@gmail.com
 * Fecha de Creación: 25/05/2021
 * Colaboradores: Daniel Ruza, Alexander Matson
*/

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemUser;
use App\Models\User;
use App\Models\System;
use App\Models\Suite;
use App\Models\InterfaceSetting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CGAController extends ApiController
{
    /**
         * @OA\Get(
         * path="/api/v1/index",
         * summary="Contador de sistemas, suites y usuarios",
         * description="Contador de sistemas, suites y usuarios",
         * operationId="cga.index",
         * tags={"CGA"},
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
         *           @OA\Property(property="suites", type="integer"),
         *           @OA\Property(property="systems", type="integer"),
         *           @OA\Property(property="users", type="integer"),
         *      ),
        *   )
         *       )
         *    ),
         *)
         */

    public function index()
    {
        $suites = Suite::where('status', self::ACTIVE)->count();
        $systems = System::where('status', self::ACTIVE)->count();
        $users = User::where('status', self::ACTIVE)->count();

        return $this->returnOne("Registro actualizado con éxito.", 200, ["suites" => $suites, "systems" => $systems, "users" => $users]);

    }
    /**
     * @OA\Get(
     * path="/api/v1/cga_system_users_online/{system_id}",
     * summary="Listado de usuarios conectados que tienen asignado un sistema específico",
     * description="Lista todas las de usuarios conectados que tienen asignado un sistema específico",
     * operationId="cga.all_system_users_online",
     * tags={"CGA"},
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
     *           @OA\Property(property="name", type="string"),
     *           @OA\Property(property="email", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *      ),
    *   )
     *       )
     *    ),
     *)
     */
    public function cga_system_users_online($system_id)
    {

        $personal_access = DB::table('personal_access_tokens')->get();


        $users = [];

        foreach ($personal_access as $token) {
            if (SystemUser::where('system_id', $system_id)->where('user_id', $token->tokenable_id)->first() && (new \Carbon\Carbon())->diffInMinutes(Carbon::createFromFormat('Y-m-d H:i:s', $token->updated_at)) < 300) {
                array_push($users, User::find($token->tokenable_id));
            }
        }


        return $this->returnMany("Consulta realizada con éxito.", 200, $users);
    }

    /**
     * @OA\Get(
     * path="/api/v1/cga_system_users_online",
     * summary="Listado de usuarios conectados",
     * description="Lista todas las de usuarios conectados",
     * operationId="cga.system_users_online'",
     * tags={"CGA"},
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
     *           @OA\Property(property="name", type="string"),
     *           @OA\Property(property="email", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *      ),
    *   )
     *       )
     *    ),
     *)
     */

    public function cga_users_online()
    {

        $personal_access = DB::table('personal_access_tokens')->get();


        $users = [];

        foreach ($personal_access as $token) {
            if ((new \Carbon\Carbon())->diffInMinutes(Carbon::createFromFormat('Y-m-d H:i:s', $token->updated_at)) < 300) {
                array_push($users, User::find($token->tokenable_id));
            }
        }

        return $this->returnMany("Consulta realizada con éxito.", 200, $users);

    }

    /**
     * @OA\Get(
     * path="/api/v1/cga_users_online_in_system",
     * summary="Listado de sistemas con sus respectivos usuarios conectados",
     * description="Lista todos los sistemas con sus respectivos usuarios conectados",
     * operationId="cga.users_online_in_system",
     * tags={"CGA"},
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
    *          ),
    *          @OA\Property(
     *              property="users",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="is_admin", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
       *           @OA\Property(property="created_at", type="string"),
       *           @OA\Property(property="updated_at", type="string")
    *          )
     *      ),
    *   )
     *       )
     *    ),
     *)
     */
    public function cga_users_online_in_system()
    {

        $systems = System::query();
        //$systems_users = [];
        if (request()->has('search')) {
            $systems = $this->withSearch($systems, ['nombre']);
        }

        if ((request()->has('sort') && request()->sort != '') || (request()->has('sort_by') && request()->sort_by != '')) {
            $systems = $this->withSort($systems, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $personal_access = DB::table('personal_access_tokens')->get();

        $systems = $systems->with('suite')->get();


        foreach ($systems as $system) {
            $users = [];

            // $users = User::select('users.name,users.is_admin,users.status,users.email,users.created_at,users.updated_at')
            //             ->leftjoin('system_user', 'users.id', '=', 'system_user.user_id')
            //             ->join('personal_access_tokens', 'users.id', '=', 'personal_access_tokens.tokenable_id');

            foreach ($personal_access as $token) {
                if (SystemUser::where('system_id', $system->id)->where('user_id', $token->tokenable_id)->where('status', self::ACTIVE)->first() && (new \Carbon\Carbon())->diffInMinutes(Carbon::createFromFormat('Y-m-d H:i:s', $token->updated_at)) < 300) {
                    array_push($users, User::find($token->tokenable_id));
                }
            }

            $system->users = $users;
            //array_push($systems_users, $system);

        }
        $struct = $this->getStruct($systems);

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);

    }

    /**
     * @OA\Post(
     * path="/api/v1/cga_disconect_user_online/{user_id}",
     * summary="Desconectar a un usuario específico",
     * description="Desconectar a un usuario específico",
     * operationId="cga.disconect_user_online'",
     * tags={"CGA"},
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
     *    description="Datos de la desconexión de un usuario",
     *    @OA\JsonContent(
     *       required={"user_id"},
     *       @OA\Property(property="user_id", type="integer", example="1"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Operación realizada con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Operación realizada con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="name", type="string"),
     *           @OA\Property(property="email", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al desconectar al usuario.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al desconectar al usuario."),
     *       @OA\Property(property="code", type="integer", example="400"),
     *  @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="user_id", type="integer"),
     *   )
     *       )
     *    )
     *)
     */


    public function cga_disconect_user_online($user_id)
    {

        $user = User::find($user_id);
        $personal_access = DB::table('personal_access_tokens')->where('tokenable_id', $user_id)->delete();


        return $this->returnOne("Operación realizada con éxito.", 200, $user);

    }

    /**
     * @OA\Post(
     * path="/api/v1/cga_disconect_all_users_online",
     * summary="Desconectar a todos los usuarios",
     * description="Desconectar a todos los usuarios",
     * operationId="cga.disconect_all_users_online'",
     * tags={"CGA"},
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
     *
     * @OA\Response(
     *    response=200,
     *    description="Operación realizada con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Operación realizada con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al desconectar los usuario.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al desconectar los usuario."),
     *       @OA\Property(property="code", type="integer", example="400"),

     *       )
     *    )
     *)
     */

    public function cga_disconect_all_users_online()
    {

        $personal_access = DB::table('personal_access_tokens')->whereNotIn('tokenable_id', [auth()->user()->id])->delete();


        return $this->returnOne("Operación realizada con éxito.", 200, null);

    }

    /**
     * @OA\Post(
     * path="/api/v1/cga_disconect_system_users_online/{system_id}",
     * summary="Desconectar a todos los usuarios de un sistema específico",
     * description="Desconectar a todos los usuarios  de un sistema específico",
     * operationId="cga.disconect_all_users_online_system'",
     * tags={"CGA"},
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
     *
     * @OA\Response(
     *    response=200,
     *    description="Operación realizada con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Operación realizada con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *
     *   )
     *       )
     *    ),
     *  @OA\Response(
     *    response=400,
     *    description="Error al desconectar los usuario.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Error al desconectar los usuario."),
     *       @OA\Property(property="code", type="integer", example="400"),

     *       )
     *    )
     *)
     */
    public function cga_disconect_system_users_online($system_id)
    {

        $personal_access = DB::table('personal_access_tokens')->get();


        $users = [];

        foreach ($personal_access as $token) {
            if (SystemUser::where('system_id', $system_id)->where('user_id', $token->tokenable_id)->first() && (new \Carbon\Carbon())->diffInMinutes(Carbon::createFromFormat('Y-m-d H:i:s', $token->updated_at)) < 300 && auth()->user()->id != $token->tokenable_id) {
                DB::table('personal_access_tokens')->where('tokenable_id', $token->tokenable_id)->delete();
            }
        }


        return $this->returnMany("Operación realizada con éxito.", 200, null);
    }

    /**
     * @OA\Put(
     * path="/api/v1/system_user/{system_user}/status_cga_change",
     * summary="Actualizar status de un usuario en el sistema CGA",
     * description="Actualiza el rol de usuario del sistema CGA (activo/inactivo)",
     * operationId="system_user.status_cga_change",
     * tags={"CGA"},
     *@OA\Parameter(
     *         name="$System_user",
     *         in="header",
     *         required=true,
     *         description="id del usuario para activar/desactivar en el sistema CGA",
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
     *    description="Dato de activacion/desactivacion en CGA",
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
     *
     *      @OA\Property(
     *       property="data",
     *       type="object",
     *      @OA\Property(
     *       property="user",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="system_id", type="string"),
     *           @OA\Property(property="nombre_usu_modificado", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *      *    ),
     *        @OA\Property(
     *        property="role",
     *        type="object",
    *              @OA\Property(property="rol", type="string"),
     *                      *
    *          ),
    *           @OA\Property(
     *          property="role status",
     *          type="object",
    *
       *           @OA\Property(property="statusrol", type="string"),
       *
    *          ),
     *
     *
     *   )
     *
     *
     *       )
     *    ),
     * ),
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

    public function status_cga_change(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }

        if (!self::check_user_system(1, $user->id)) {
            $user = self::create_system_user_internal(1, $user->id);
            return $this->returnOne("Registro actualizado con éxito.", 200, $user);
        }

        $usuario = SystemUser::where('system_id', 1)->where('user_id', $user->id)->first();

        $usuario->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $usuario->name_user_updated = auth()->user()->name;
        $usuario->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $usuario);
    }


    private function check_user_system($system_id, $user)
    {
        if (SystemUser::where('system_id', $system_id)->where('user_id', $user)->first()) {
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

    /**
         * @OA\Get(
         * path="api/v1/cga_list_users",
         * summary="Listar los usuarios y agrega check si estan activos en CGA",
         * description="Lista los usuarios y agrega un campo para validar que estan activos en CGA",
         * operationId="cga_list_users",
         * tags={"CGA"},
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
         *           @OA\Property(property="name", type="string"),
         *           @OA\Property(property="email", type="string"),
         *           @OA\Property(property="status", type="string"),
         *           @OA\Property(property="created_at", type="string"),
         *           @OA\Property(property="updated_at", type="string"),
         *           @OA\Property(property="activo_cga", type="string"),
         *      ),
        *   )
         *       )
         *    ),
         *)
         */

    public function cga_list_users()
    {

        $users = User::query();

        // En este caso solo filtra el status de los usuarios de CGA
        if (request()->filled('status')) {
            $users = $users->join('system_user', 'users.id', '=', 'system_user.user_id')
            ->where('system_user.status', request()->status)
            ->where('system_user.system_id', 1)
            ->select('users.*');
        }

        if (request()->has('return_fields')) {
            $users = $users->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $users = $this->withSearch($users, ['name', 'email']);
        }


        if (request()->has('sort') || request()->has('sort_by')) {
            $users = $this->withSort($users, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $system_users = SystemUser::where('system_id', 1)->where('status', 'activo')->get();

        $lista = $this->getStruct($users->with(['system_users' => function ($query) {
            $query->where('system_id', 1);
        }])->get()->map(function ($usuario) use ($system_users) {
            $usuario->activo_cga = ($system_users->contains('user_id', $usuario->id)) ? self::ACTIVE : self::INACTIVE;
            return $usuario;
        }));

        return $this->returnMany("Consulta realizada con éxito.", 200, $lista['data'], $lista['metadata']);

    }
}
