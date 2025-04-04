<?php

namespace App\Http\Controllers\Template;

use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use App\Models\Template\Event;
use Illuminate\Support\Facades\Validator;

class EventController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/template/events",
     * summary="Listado de periodos",
     * description="Lista todos los periodos",
     * operationId="events.index",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
     *      ),
     *   )
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $events = Event::query();

        if (request()->has('return_fields')) {
            $events = $events->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $events = $this->withSearch($events, ['name', 'description']);
        }

        if (request()->filled('status')) {
            $events = $this->withStatus($events, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $events = $this->withSort($events, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($events->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }

    /**
     * @OA\Get(
     * path="/api/v1/template/events/{event}",
     * summary="Ver un evento",
     * description="Retorna un evento",
     * operationId="events.show",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *           @OA\Property(property="name", type="string"),
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
        $event = Event::query();
        if (request()->has('return_fields')) {
            $event = $event->select(explode(',', request()->return_fields));
        }

        $event->where('id', $id);

        if (is_null($event->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $event->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/template/events",
     * summary="Guardar un evento",
     * description="Almacena en la base de datos un evento",
     * operationId="events.store",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *    description="Datos de los periodos",
     *    @OA\JsonContent(
     *       required={"name","description"},
     *       @OA\Property(property="name", type="string", example="ORH +"),
     *       @OA\Property(property="description", type="string", example="Descripción"),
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *             ),
     *       )
     *    )
     *)
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:template.events|max:255',
            'description' => 'max:255',
            'age' => 'required',
            'validation_date' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $event = Event::create([
            'name' => $request->name,
            'description' => $request->description,
            "age" => $request->age,
            "validation_date" => $request->validation_date,
            'name_user_created' => $user->fullname
        ]);

        return $this->returnOne("Registro actualizado con éxito.", 201, $event);
    }

    /**
     * @OA\Put(
     * path="/api/v1/template/events/{event}",
     * summary="Actualizar un evento",
     * description="Actualiza un evento",
     * operationId="events.update",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *    description="Datos de los periodos",
     *    @OA\JsonContent(
     *       required={"name","description"},
     *       @OA\Property(property="name", type="string", example="ARH -"),
     *       @OA\Property(property="description", type="string", example="Descripción"),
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *             ),
     *       )
     *    )
     *)
     */
    public function update(Request $request, Event $event)
    {
        $validator = Validator::make($request->all(), [
            'name' => "unique:template.events,name,{$event->id}|max:255",
            'description' => 'max:255',
            'age' => 'required',
            'validation_date' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }
        if ($request->has('name') && $request->filled('name')) {
            $event->name = $request->name;
        }
        if ($request->has('description') && $request->filled('description')) {
            $event->description = $request->description;
        }
        if ($request->has('age') && $request->filled('age')) {
            $event->age = $request->age;
        }
        if ($request->has('validation_date') && $request->filled('validation_date')) {
            $event->validation_date = $request->validation_date;
        }
        if (!$event->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $event);
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $event->name_user_updated = $user->fullname;
        $event->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $event);
    }

    /**
     * @OA\Put(
     * path="/api/v1/template/events/{event}/status_change",
     * summary="Actualiza el status de un evento",
     * description="Actualiza el status de un evento (activo/inactivo)",
     * operationId="events.status_change",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *    description="Datos del evento",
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
    public function status_change(Request $request, Event $event)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        $event->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $event->name_user_updated = $user->fullname;
        $event->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $event);
    }

    /**
     * @OA\Put(
     * path="/api/v1/template/events/{event}/principal",
     * summary="Actualiza el principal de un evento",
     * description="Actualiza el principal de un evento (activo/inactivo)",
     * operationId="events.principal",
     * tags={"Events"},
     *@OA\Parameter(
     *         name="system_id",
     *         in="header",
     *         required=true,
     *         description="Es el id al sistema que intenta ingresar",
     *         @OA\Schema(
     *             type="string"
     *        )
     *    ),
     *@OA\Parameter(
     *         name="company_id",
     *         in="header",
     *         required=true,
     *         description="Es el id de la empresa del usuario para ingresar",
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
     *    description="Datos del evento",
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
     *           @OA\Property(property="description", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="principal", type="string"),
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
    public function principal(Request $request, Event $event)
    {
        switch ($event->principal) {
            case self::ACTIVE:
                $event->principal = self::INACTIVE;
                break;
            default:
                Event::where('principal', self::ACTIVE)->update(['principal' => self::INACTIVE]);

                $event->principal = self::ACTIVE;
                break;
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $event->name_user_updated = $user->fullname;
        $event->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $event);
    }
}
