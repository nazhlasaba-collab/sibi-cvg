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
use App\Models\User;
use Spatie\Permission\Models\Role;
use App\Models\SystemUser;
use Illuminate\Support\Facades\Hash;

class UserController extends ApiController
{
    /**
      * @OA\Get(
      * path="/api/v1/users",
      * summary="Listado usuarios",
      * description="Lista todos las usuarios registrados",
      * operationId="users.index",
      * tags={"Users"},
      *@OA\Parameter(
      *         name="system_id",
      *         in="header",
      *         description="Es el id al sistema que intenta ingresar",
      *         @OA\Schema(
      *             type="string"
      *        )
      *    ),
      * @OA\Parameter(
      *         name="Authorization",
      *         in="header",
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
      *           @OA\Property(property="is_admin", type="string"),
      *           @OA\Property(property="status", type="string"),
      *           @OA\Property(property="email", type="string"),
      *           @OA\Property(property="created_at", type="string"),
      *           @OA\Property(property="updated_at", type="string"),
      *      ),
      *   ),
      * @OA\Property(
      *       property="systems",
      *       type="object",
      *   )
      *
      *       )
      *    ),
      *)
      */
    public function index()
    {

        $users = User::query();
        if (request()->has('return_fields')) {
            $users = $users->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $users = $this->withSearch($users, ['name', 'email']);
        }

        if (request()->filled('status')) {
            $users = $this->withStatus($users, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $users = $this->withSort($users, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($users->with('systems')->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }

    /**
      * @OA\Post(
      * path="/api/v1/users",
      * summary="Guardar un usuario",
      * description="Almacena en la base de datos un nuevo usuario",
      * operationId="users.store",
      * tags={"Users"},
      *@OA\Parameter(
      *         name="system_id",
      *         in="header",
      *         description="Es el id al sistema que intenta ingresar",
      *         @OA\Schema(
      *             type="string"
      *        )
      *    ),
      * @OA\Parameter(
      *         name="Authorization",
      *         in="header",
      *         description="Token de autenticación tipo Bearer ejemplo: Bearer 1|voBVdaMxCxdHi0AjK2QMt751TQuMXB1gTC1hLCqn",
      *         @OA\Schema(
      *             type="string"
      *        )
      *    ),
      * @OA\RequestBody(
      *    required=true,
      *    description="Datos del usuario",
      *    @OA\JsonContent(
      *       required={"name","email","password"},
      *       @OA\Property(property="name", type="string", example="Jesús Ruiz"),
      *       @OA\Property(property="is_admin", type="string", example="true"),
      *       @OA\Property(property="email", type="string", example="jesus.ruiz@cvg.gob.ve"),
      *       @OA\Property(property="password", type="string", example="*********"),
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
      *           @OA\Property(property="name", type="string"),
      *           @OA\Property(property="is_admin", type="string"),
      *           @OA\Property(property="status", type="string"),
      *           @OA\Property(property="email", type="string"),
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
      *           @OA\Property(property="name", type="string"),
      *           @OA\Property(property="is_admin", type="string"),
      *           @OA\Property(property="email", type="string"),
      *   )
      *       )
      *    )
      *)
      */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|unique:users|max:255',
            'name' => 'required|max:255',
            'password' => 'required|confirmed|min:6|max:50',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        if ($request->system_id) {
            SystemUser::create([
                'system_id' => $request->system_id,
                'user_id' => $user->id,
            ]);
        }


        return $this->returnOne("Creación de usuario realizada con éxito.", 201, $user);

    }

    /**
       * @OA\Get(
       * path="/api/v1/users/{user}",
       * summary="Ver un usuario",
       * description="Retorna un usuario en específico",
       * operationId="users.show",
       * tags={"Users"},
       *@OA\Parameter(
       *         name="system_id",
       *         in="header",
       *         description="Es el id al sistema que intenta ingresar",
       *         @OA\Schema(
       *             type="string"
       *        )
       *    ),
       * @OA\Parameter(
       *         name="Authorization",
       *         in="header",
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
       *           @OA\Property(property="is_admin", type="string"),
       *           @OA\Property(property="name", type="string"),
       *           @OA\Property(property="status", type="string"),
       *           @OA\Property(property="email", type="string"),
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
        $user = User::query();

        if (request()->has('return_fields')) {
            $user = $user->select(explode(',', request()->return_fields));
        }

        $user->where('id', $id);

        if (is_null($user->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $user->first());
    }

    /**
         * @OA\Put(
         * path="/api/v1/users/{user}",
         * summary="Actualizar un usuario",
         * description="Actualiza un usuario en específico",
         * operationId="users.update",
         * tags={"Users"},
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
         *    description="Datos de la profesión",
         *    @OA\JsonContent(
         *       @OA\Property(property="name", type="string", example="Jesús Ruiz"),
         *       @OA\Property(property="email", type="string", example="jesus.ruiz@cvg.gob.ve"),
         *       @OA\Property(property="password", type="string", example="*********"),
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
         *           @OA\Property(property="name", type="string"),
         *           @OA\Property(property="is_admin", type="string"),
         *           @OA\Property(property="email", type="string"),
         *           @OA\Property(property="status", type="string"),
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
         *           @OA\Property(property="name", type="string"),
         *           @OA\Property(property="is_admin", type="string"),
         *           @OA\Property(property="email", type="string"),
         *           @OA\Property(property="status", type="string"),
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
         *           @OA\Property(property="name", type="string"),
         *           @OA\Property(property="email", type="string"),
         *           @OA\Property(property="password", type="string"),
         *   )
         *       )
         *    )
         *)
         */
    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'unique:users,email,'.$user->id.'|max:255',
            'name' => 'max:255',
            'password' => 'nullable|confirmed|min:6|max:50',
            //'password_confirmation' => 'nullable|min:6|max:50',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }

        if ($request->has('name') && $request->filled('name')) {
            $user->name = $request->name;
        }

        if ($request->has('email') && $request->filled('email')) {
            // if(User::where('email', $request->email)->first())
            // {
            //     return $this->returnOne("Error al actualizar el registro. Este correo ya se encuentra en uso", 400, $validator->errors());
            // }
            $user->email = $request->email;
        }

        if ($request->has('password') && $request->filled('password')) {
            if ($request->password !== $request->password_confirmation) {
                return $this->returnOne("No se realizó el cambio de password ya que no coinciden.", 400, $user);
            }
            $user->password = Hash::make($request->password);
        }
        if (!$user->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $user);
        }
        $user->name_user_updated = auth()->user()->name;
        $user->update();

        if ($request->has('role_id') && $request->filled('role_id')) {
            $role = Role::find($request->role_id);
            $user->assignRole($role->name);

        }

        return $this->returnOne("Actualización de usuario realizada con éxito.", 203, $user);

    }

    /**
     * @OA\Put(
     * path="/api/v1/users/{user}/status_change",
     * summary="Actualizar status de un usuario",
     * description="Actualiza el status de un usuario en específico (activo/inactivo)",
     * operationId="users.status_change",
     * tags={"Users"},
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
    public function status_change(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        $user->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $user->name_user_updated = auth()->user()->name;
        $user->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $user);
    }


}
