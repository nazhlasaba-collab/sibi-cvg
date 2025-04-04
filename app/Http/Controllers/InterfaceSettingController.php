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
use App\Models\InterfaceSetting;

class InterfaceSettingController extends ApiController
{
    /**
    * @OA\Get(
    * path="/api/v1/interface_settings",
    * summary="Listado configuración de interfaces",
    * description="Lista todos las configuración de interfaces registradas",
    * operationId="interface_settings.index",
    * tags={"Interface Settings"},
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
    *           @OA\Property(property="background_color", type="string"),
    *           @OA\Property(property="status", type="string"),
    *           @OA\Property(property="status_sidebar", type="string"),
    *      ),
    *   )
    *       )
    *    ),
    *)
    */
    public function index()
    {
        $interface_settings = InterfaceSetting::query();
        if (request()->has('return_fields')) {
            $interface_settings = $interface_settings->select(explode(',', request()->return_fields));
        }

        return $this->returnMany("Consulta realizada con éxito.", 200, $interface_settings->with('user', 'suite')->get());
    }

    /**
     * @OA\Get(
     * path="/api/v1/interface_settings/{interface_setting}",
     * summary="Ver una configuracion de interfaz",
     * description="Retorna una configuracion de interfaz en específico",
     * operationId="interface_settings.show",
     * tags={"Interface Settings"},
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
     *           @OA\Property(property="background_color", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="status_sidebar", type="string"),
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
        $interface_setting = InterfaceSetting::query();
        if (request()->has('return_fields')) {
            $interface_setting = $interface_setting->select(explode(',', request()->return_fields));
        }

        $interface_setting->where('id', $id);

        if (is_null($interface_setting->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $interface_setting->with('user', 'suite')->first());
    }

    /**
     * @OA\Put(
     * path="/api/v1/interface_settings/{interface_setting}",
     * summary="Actualizar una configuración de interfaz",
     * description="Actualiza una configuración de interfaz en específico",
     * operationId="interface_settings.update",
     * tags={"Interface Settings"},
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
     *    description="Datos de la configuración de la interfaz",
     *    @OA\JsonContent(
     *       required={"background_color","status_sidebar"},
     *       @OA\Property(property="background_color", type="string", example="2020"),
     *       @OA\Property(property="status_sidebar", type="string", example="Descripción"),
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
     *           @OA\Property(property="background_color", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="status_sidebar", type="string"),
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
     *           @OA\Property(property="background_color", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="status_sidebar", type="string"),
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
     *           @OA\Property(property="background_color", type="string"),
     *           @OA\Property(property="status_sidebar", type="string"),
     *   )
     *       )
     *    )
     *)
     */
    public function update(Request $request, InterfaceSetting $interface_setting)
    {

        if (auth()->user()->id == $interface_setting->user_id || auth()->user()->hasRole(self::SUPER_ADMIN)) {
            $validator = Validator::make($request->all(), [
                'background_color' => 'max:255',
                'text_color' => 'max:255',
                'status_sidebar' => 'max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => "Error al actualizar el registro.",
                    'code' => 400,
                    'data' => $validator->errors(),
                ]);
            }
            if ($request->has('background_color') && $request->filled('background_color')) {
                $interface_setting->background_color = json_encode($request->background_color);
            }
            if ($request->has('text_color') && $request->filled('text_color')) {
                $interface_setting->text_color = json_encode($request->text_color);
            }
            if ($request->has('status_sidebar') && $request->filled('status_sidebar')) {
                $interface_setting->status_sidebar = $request->status_sidebar;
            }
            if (!$interface_setting->isDirty()) {
                return $this->returnOne(__('NoChangeMessage'), 202, $interface_setting);
            }
            $interface_setting->name_user_updated = auth()->user()->name;
            $interface_setting->update();
            return $this->returnOne("Registro actualizado con éxito.", 200, $interface_setting);
        }
    }
}
