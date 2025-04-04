<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Company;

class CompanyController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/planvac/all_companies",
     * summary="Listado de empresas activos",
     * description="Lista todos las empresas registrados activos",
     * operationId="all_companies.all_companies",
     * tags={"Companies"},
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
     *           @OA\Property(property="group_id", type="string"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="rif", type="string"),
     *           @OA\Property(property="email", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
     *      ),
     *   ),
     *       )
     *    ),
     *)
     */

    public function all_companies(Request $request)
    {
        $companies = Company::query();
        $companies->whereHas('company_systems', function ($company_systems) use ($request) {
            $company_systems->where('system_id', $request->header('system_id'))->where('status', self::ACTIVE);
        });
        $companies->where('status', self::ACTIVE)->orderBy('name', 'ASC');

        $struct = $this->getStruct($companies->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }


    /**
     * @OA\Get(
     * path="/api/v1/planvac/companies",
     * summary="Listado de empresas",
     * description="Lista todos las empresas registrados",
     * operationId="companies.index",
     * tags={"Companies"},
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
     *      ),
     *   ),
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $companies = Company::query();
        // if (request()->has('return_fields')) {
        //     $companies = $companies->select(explode(',', request()->return_fields));
        // }

        // if (request()->has('search')) {
        //     $companies = $this->withSearch($companies, ['nombre']);
        // }

        // if (request()->filled('status')) {
        //     $companies = $this->withStatus($companies, request()->status);
        // }

        // if (request()->has('sort') || request()->has('sort_by')) {
        //     $companies = $this->withSort($companies, request()->has('sort_by') ? request()->sort_by : $this::NOMBRE, request()->has('sort') ? request()->sort : $this::ASC);
        // }

        $companies->where('id', 1);

        $struct = $this->getStruct($companies->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }


    /**
     * @OA\Get(
     * path="/api/v1/planvac/companies/{company}",
     * summary="Ver una company",
     * description="Retorna una company en específico",
     * operationId="companies.show",
     * tags={"Companies"},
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
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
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

        $company = Company::where('id', $id);
        if (is_null($company)) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $company->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/planvac/companies",
     * summary="Guardar una company",
     * description="Almacena en la base de datos una nueva company",
     * operationId="companies.store",
     * tags={"Companies"},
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
     *    description="Datos de la empresa",
     *    @OA\JsonContent(
     *       required={"nombre"},
     *       @OA\Property(property="nombre", type="string", example="CVG"),
     *   ),
     *),
     * @OA\Response(
     *    response=200,
     *    description="Registro agregado con éxito.",
     *    @OA\JsonContent(
     *       @OA\Property(property="message", type="string", example="Registro agregado con éxito."),
     *       @OA\Property(property="code", type="integer", example="200"),
     *   @OA\Property(
     *       property="data",
     *       type="object",
     *           @OA\Property(property="id", type="integer"),
     *           @OA\Property(property="nombre", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="created_at", type="string"),
     *           @OA\Property(property="updated_at", type="string"),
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
     *   )
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|unique:ambiente.companies|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $company = Company::create([
            'nombre' => $request->nombre,
            'name_user_updated' => auth()->user()->name,
        ]);

        return $this->returnOne("Registro agregado con éxito.", 201, $company);
    }
    /**
     * @OA\Put(
     * path="/api/v1/planvac/companies/{company}",
     * summary="Actualizar una empresa",
     * description="Actualiza una empresa en específico",
     * operationId="companies.update",
     * tags={"Companies"},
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
     *    description="Datos de la empresa",
     *    @OA\JsonContent(
     *       required={"nombre"},
     *       @OA\Property(property="nombre", type="string", example="CVG"),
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
     *   )
     *       )
     *    )
     *)
     */
    public function update(Request $request, Company $company)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'unique:ambiente.companies,nombre,' . $company->id . '|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        if ($request->has('nombre') && $request->filled('nombre')) {
            $company->nombre = $request->nombre;
        }

        if (!$company->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $company);
        }

        $company->name_user_updated = auth()->user()->name;
        $company->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $company);
    }

    /**
     * @OA\Put(
     * path="/api/v1/planvac/companies/{company}/status_change",
     * summary="Actualizar status de una company",
     * description="Actualiza el status de una company en específico (activo/inactivo)",
     * operationId="companies.status_change",
     * tags={"Companies"},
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
     *    description="Datos de la empresa",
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
    public function status_change(Request $request, Company $company)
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
        $company->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $company->name_user_updated = auth()->user()->name;
        $company->update();
        return response()->json([
            'message' => "Registro actualizado con éxito.",
            'code' => 200,
            'data' => $company,
        ]);
    }
}
