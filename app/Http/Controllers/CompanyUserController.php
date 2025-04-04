<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\CompanyUser;
use App\Models\InterfaceSetting;
use App\Models\Company;
use App\Models\User;

class CompanyUserController extends ApiController
{
    /**
    * @OA\Get(
    * path="/api/v1/planvac/company_user",
    * summary="Listado de asignaciones de empresas",
    * description="Lista todos las asignaciones de empresas registrados",
    * operationId="company_user.index",
    * tags={"Companies Users"},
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
    *         name="company",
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
    *           @OA\Property(property="company_id", type="string"),
    *           @OA\Property(property="user_id", type="string"),
    *           @OA\Property(property="created_at", type="string"),
    *           @OA\Property(property="updated_at", type="string"),
    *           @OA\Property(
    *              property="company",
    *              type="object",
    *                   @OA\Property(property="id", type="integer"),
    *                  @OA\Property(property="nombre", type="string"),
    *                  @OA\Property(property="status", type="string"),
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
        $company_user = CompanyUser::query();
        $company_user_adms = CompanyUser::query();
        if (request()->has('company')) {
            $company_user = $company_user->where('company_id', request()->company);
            $company_user_adms = $company_user_adms->where('company_id', request()->company);
        }

        $company_user = $company_user->with('company', 'user');
        $company_user_adms = $company_user_adms->with('company', 'user');

        //$company_user->role('super_admin');
        $admin_systems = $company_user_adms->role(self::ADMIN_SYSTEM)->orderBy('id', 'asc')->get();
        $analysts = $company_user->role(self::ANALYST)->orderBy('id', 'asc')->get();
        return $this->returnMany("Consulta realizada con éxito.", 200, ['admin_systems' => $admin_systems, 'analysts' => $analysts]);

    }

    /**
     * @OA\Get(
     * path="/api/v1/planvac/company_user/{company_user}",
     * summary="Ver un usuario",
     * description="Retorna un usuario en específico",
     * operationId="company_user.show",
     * tags={"Companies Users"},
     *@OA\Parameter(
     *         name="company_id",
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
     *           @OA\Property(property="company_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *           @OA\Property(
     *              property="company",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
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
        $user_company = CompanyUser::where('id', $id);


        if (is_null($user_company->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $user_company->with('user', 'company', 'user.interface_settings')->first());
    }

    public function create()
    {
        $companys = Company::all();
        $users = User::all();

        return $this->returnOne("Consulta realizada con éxito.", ['companys' => $companys, 'users' => $users]);

    }

    /**
     * @OA\Post(
     * path="/api/v1/planvac/company_user",
     * summary="Guardar una asignación de sistema",
     * description="Almacena en la base de datos una nueva asignación de sistema",
     * operationId="company_user.store",
     * tags={"Companies Users"},
     *@OA\Parameter(
     *         name="company_id",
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
     *       required={"company_id","user_id",},
     *       @OA\Property(property="company_id", type="string", example="1"),
     *       @OA\Property(property="user_id", type="string", example="1"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Empresa agregado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Empresa agregado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="company_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     * @OA\Property(
     *              property="company",
     *              type="object",
    *                   @OA\Property(property="id", type="integer"),
     *                  @OA\Property(property="nombre", type="string"),
     *                  @OA\Property(property="status", type="string"),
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
     *           @OA\Property(property="company_id", type="string"),
     *           @OA\Property(property="user_id", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_id' => 'required',
            'user_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al crear el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }

        $company_user = CompanyUser::create([
            'company_id' => $request->company_id,
            'user_id' => $request->user_id,
            'name_user_updated' => auth()->user()->name
        ]);

        $company_user = CompanyUser::where('id', $company_user->id)->with('company', 'user')->first();

        return $this->returnOne("Empresa asignado al usuario con éxito.", 201, $company_user);
    }
    /**
        * @OA\Put(
        * path="/api/v1/planvac/company_user/{company_user}/status_change",
        * summary="Actualizar status de una asignación de sistema",
        * description="Actualiza el status de una asignación de sistema en específico (activo/inactivo)",
        * operationId="company_user.status_change",
        * tags={"Companies Users"},
        *@OA\Parameter(
        *         name="company_id",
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
        *           @OA\Property(property="company_id", type="string"),
        *           @OA\Property(property="user_id", type="string"),
        *          @OA\Property(
        *              property="company",
        *              type="object",
       *                   @OA\Property(property="id", type="integer"),
        *                  @OA\Property(property="nombre", type="string"),
        *                  @OA\Property(property="status", type="string"),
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
    public function status_change(Request $request, CompanyUser $company_user)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }

        //$usuario = CompanyUser::where('company_id', $company_user->company_id)->where('user_id', $company_user->user_id)->first();

        $company_user->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        if ($request->status) {
            $company_user->status = self::ACTIVE;
            $company_user->assignRole(self::ADMIN_SYSTEM);
        } else {
            $company_user->status = self::INACTIVE;
            $company_user->removeRole(self::ANALYST);
            $company_user->removeRole(self::ADMIN_SYSTEM);
        }

        $company_user->name_user_updated = auth()->user()->name;
        $company_user->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $company_user);
    }


    /**
     * @OA\Post(
     * path="/api/v1/company_user/assing_company_user",
     * summary="Crea la asignación entre company y user con su respectivo rol (self::ADMIN_SYSTEM)",
     * description="Crea la asignación entre company y user con su respectivo rol (self::ADMIN_SYSTEM)",
     * operationId="company_user.assing_company_user",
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


    public function create_company_user(Request $request, $company_id, $user_id)
    {

        if (!self::check_user_company($company_id, $user_id)) {
            $company_user = self::create_company_user_internal($company_id, $user_id);
            return $this->returnOne("Registro actualizado con éxito.", 201, $company_user);
        } elseif (!self::check_user_company_with_role($company_id, $user_id, self::ADMIN_SYSTEM)) {
            $company_user = CompanyUser::where('company_id', $company_id)->where('user_id', $user_id)->first();
            $company_user->assignRole(self::ADMIN_SYSTEM);
            return $this->returnOne("Registro actualizado con éxito.", 201, $company_user);
        }
        return $this->returnOne("Este usuario ya tiene la empresa asignada.", 204, null);

    }


    private function check_user_company($company_id, $company_user)
    {
        return (CompanyUser::where('company_id', $company_id)->where('user_id', $company_user)->first()) ? true : false;
    }

    private function create_company_user_internal($company_id, $user_id)
    {

        $company_user = CompanyUser::create([
            'company_id' => (int) $company_id,
            'user_id' => (int) $user_id,
            'status' => self::ACTIVE,
            'name_user_updated' => auth()->user()->name
        ]);

        if (count(InterfaceSetting::bySystemAndUser(4, (int) $user_id)->get()) == 0) {
            InterfaceSetting::create([
                'suite_id' => 2,
                'user_id' => (int) $user_id
            ]);
        }

        $company_user->assignRole(self::ADMIN_SYSTEM);
        return $company_user;
    }


    public function create_company_user_analyst(Request $request, $company_id, $user_id)
    {

        if (!self::check_user_company($company_id, $user_id)) {
            $company_user = self::create_company_user_internal_analyst($company_id, $user_id);
            return $this->returnOne("Registro actualizado con éxito.", 201, $company_user);
        } elseif (!self::check_user_company_with_role($company_id, $user_id, self::ANALYST)) {
            $company_user = CompanyUser::where('company_id', $company_id)->where('user_id', $user_id)->first();
            $company_user->assignRole(self::ANALYST);
            return $this->returnOne("Registro actualizado con éxito.", 201, $company_user);

        }

        return $this->returnOne("Este usuario ya tiene la empresa asignada.", 204, null);

    }



    private function create_company_user_internal_analyst($company_id, $user_id)
    {

        $company_user = CompanyUser::create([
            'company_id' => (int) $company_id,
            'user_id' => (int) $user_id,
            'status' => self::ACTIVE,
            'name_user_updated' => auth()->user()->name
        ]);

        if (count(InterfaceSetting::bySystemAndUser(4, (int) $user_id)->get()) == 0) {
            InterfaceSetting::create([
                'suite_id' => 2,
                'user_id' => (int) $user_id
            ]);
        }

        $company_user->assignRole(self::ANALYST);
        return $company_user;
    }

    private function check_user_company_with_role($company_id, $user_id, $role)
    {
        $company_user = (CompanyUser::where('company_id', $company_id)->where('user_id', $user_id)->first());
        if ($company_user) {
            return $company_user->hasRole($role) ? 1 : 0;
        }
        return true;
    }



    public function removeAnalyst(CompanyUser $company_user)
    {
        $company_user->removeRole(self::ANALYST);
        return $this->returnOne("Registro actualizado con éxito.", 200, $company_user);

    }

    public function removeAdminSystem(CompanyUser $company_user)
    {
        $company_user->removeRole(self::ADMIN_SYSTEM);
        return $this->returnOne("Registro actualizado con éxito.", 200, $company_user);

    }

    public function reportPermissionAssignRevoke(CompanyUser $company_user)
    {
        if ($company_user->hasPermissionTo(self::VIEW_REPORTS)) {
            $company_user->revokePermissionTo(self::VIEW_REPORTS);
        } else {
            $company_user->givePermissionTo(self::VIEW_REPORTS);
        }
        return $this->returnOne("Registro actualizado con éxito.", 200, $company_user);

    }



}
