<?php

namespace App\Http\Controllers\Reenactor;

use App\Enums\ApprovalEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\ApiController;
use App\Models\Template\Event;
use App\Models\Template\Person;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

// use DateTime;

class PersonController extends ApiController
{
    /**
     * @OA\Get(
     * path="/api/v1/reenactor/people",
     * summary="Listado de las personas",
     * description="Lista todos las personas registrados en la base de datos",
     * operationId="person.index",
     * tags={"People"},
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
     *           @OA\Property(property="shoesize_id", type="integer"),
     *           @OA\Property(property="jumpsuitsize_id", type="integer"),
     *           @OA\Property(property="tshirtsize_id", type="integer"),
     *           @OA\Property(property="reenactor_role_id", type="integer"),
     *           @OA\Property(property="period_id", type="integer"),
     *           @OA\Property(property="person_id", type="integer"),
     *           @OA\Property(property="approval", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
     *      ),
     *   )
     *       )
     *    ),
     *)
     */
    public function index()
    {
        $people = Person::query();

        if (request()->has('return_fields')) {
            $people = $people->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $people = $this->withSearch($people, ['cedula', 'rif', 'first_name', 'last_name']);
        }

        if (request()->filled('status')) {
            $people = $this->withStatus($people, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $people = $this->withSort($people, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $people->with('event');

        $struct = $this->getStruct($people->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }

    /**
     * @OA\Get(
     * path="/api/v1/reenactor/person/{person}",
     * summary="Ver una persona",
     * description="Retorna una persona",
     * operationId="person.show",
     * tags={"People"},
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
     *           @OA\Property(property="shoesize_id", type="integer"),
     *           @OA\Property(property="jumpsuitsize_id", type="integer"),
     *           @OA\Property(property="tshirtsize_id", type="integer"),
     *           @OA\Property(property="reenactor_role_id", type="integer"),
     *           @OA\Property(property="period_id", type="integer"),
     *           @OA\Property(property="person_id", type="integer"),
     *           @OA\Property(property="approval", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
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
        $person = Person::query();
        if (request()->has('return_fields')) {
            $person = $person->select(explode(',', request()->return_fields));
        }

        $person->where('id', $id)->with('event');

        if ($person->first() === null) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $person->first());
    }

    /**
     * @OA\Post(
     * path="/api/v1/reenactor/person",
     * summary="Guardar una persona",
     * description="Almacena en la base de datos una persona",
     * operationId="person.store",
     * tags={"People"},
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
     *    description="Datos de las tallas de los zapatos",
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
     *           @OA\Property(property="shoesize_id", type="integer"),
     *           @OA\Property(property="jumpsuitsize_id", type="integer"),
     *           @OA\Property(property="tshirtsize_id", type="integer"),
     *           @OA\Property(property="reenactor_role_id", type="integer"),
     *           @OA\Property(property="period_id", type="integer"),
     *           @OA\Property(property="person_id", type="integer"),
     *           @OA\Property(property="approval", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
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
            'event_id' => 'required',
            'dni' => 'required|unique:people',
            'first_name' => 'required',
            'last_name' => 'required',
            'birthdate' => 'required',
            'sex' => 'required',
            'bank' => 'required',
            'bank_type' => 'required',
            'bank_account_number' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $person = Person::create([
            "event_id" => $request->event_id,
            "dni" => $request->dni,
            "name" => $request->name,
            "lastname" => $request->lastname,
            "email" => $request->email,
            "phone" => $request->phone,
            "address" => $request->address,
            "birthdate" => $request->birthdate,
            "bloodtype" => $request->bloodtype,
            "profession" => $request->profession,
            "gender" => $request->gender,
            'name_user_created' => $user->fullname
        ]);

        return $this->returnOne("Registro actualizado con éxito.", 201, $person->with('event')->find($person->id));
    }

    /**
     * @OA\Put(
     * path="/api/v1/reenactor/person/{person}",
     * summary="Actualizar una persona",
     * description="Actualiza una persona",
     * operationId="person.update",
     * tags={"People"},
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
     *    description="Datos de las tallas de los zapatos",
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
     *           @OA\Property(property="shoesize_id", type="integer"),
     *           @OA\Property(property="jumpsuitsize_id", type="integer"),
     *           @OA\Property(property="tshirtsize_id", type="integer"),
     *           @OA\Property(property="reenactor_role_id", type="integer"),
     *           @OA\Property(property="period_id", type="integer"),
     *           @OA\Property(property="person_id", type="integer"),
     *           @OA\Property(property="approval", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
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
     *           @OA\Property(property="shoesize_id", type="integer"),
     *           @OA\Property(property="jumpsuitsize_id", type="integer"),
     *           @OA\Property(property="tshirtsize_id", type="integer"),
     *           @OA\Property(property="reenactor_role_id", type="integer"),
     *           @OA\Property(property="period_id", type="integer"),
     *           @OA\Property(property="person_id", type="integer"),
     *           @OA\Property(property="approval", type="string"),
     *           @OA\Property(property="status", type="string"),
     *           @OA\Property(property="name_user_updated", type="string"),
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
    public function update(Request $request, Person $person)
    {
        $validator = Validator::make($request->all(), [
            'dni' => "required|unique:people,dni,{$person->id}",
            'first_name' => 'required',
            'last_name' => 'required',
            'birthdate' => 'required',
            'sex' => 'required',
            'bank' => 'required',
            'bank_type' => 'required',
            'bank_account_number' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al actualizar el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $person = Person::create([
            "event_id" => $request->event_id,
            "dni" => $request->dni,
            "name" => $request->name,
            "lastname" => $request->lastname,
            "email" => $request->email,
            "phone" => $request->phone,
            "address" => $request->address,
            "birthdate" => $request->birthdate,
            "bloodtype" => $request->bloodtype,
            "profession" => $request->profession,
            "gender" => $request->gender,
            'name_user_created' => $user->fullname
        ]);

        if ($request->has('event_id') && $request->filled('event_id')) {
            $person->event_id = $request->event_id;
        }
        if ($request->has('dni') && $request->filled('dni')) {
            $person->dni = $request->dni;
        }
        if ($request->has('name') && $request->filled('name')) {
            $person->name = $request->name;
        }
        if ($request->has('lastname') && $request->filled('lastname')) {
            $person->lastname = $request->lastname;
        }
        if ($request->has('email') && $request->filled('email')) {
            $person->email = $request->email;
        }
        if ($request->has('phone') && $request->filled('phone')) {
            $person->phone = $request->phone;
        }
        if ($request->has('address') && $request->filled('address')) {
            $person->address = $request->address;
        }
        if ($request->has('birthdate') && $request->filled('birthdate')) {
            $person->birthdate = $request->birthdate;
        }
        if ($request->has('bloodtype') && $request->filled('bloodtype')) {
            $person->bloodtype = $request->bloodtype;
        }
        if ($request->has('profession') && $request->filled('profession')) {
            $person->profession = $request->profession;
        }
        if ($request->has('gender') && $request->filled('gender')) {
            $person->gender = $request->gender;
        }

        if (!$person->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $person->with('blood_type')->find($person->id));
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);
        $person->name_user_updated = $user->fullname;
        $person->update();

        return $this->returnOne("Registro actualizado con éxito.", 200, $person->with('blood_type')->find($person->id));
    }
}
