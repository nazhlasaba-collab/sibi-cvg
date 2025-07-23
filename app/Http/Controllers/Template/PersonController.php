<?php

namespace App\Http\Controllers\Template;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Template\Person;

class PersonController extends ApiController
{
    public function index()
    {
        $people = Person::query();
        if (request()->has('return_fields')) {
            $people = $people->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $people = $this->withSearch($people, [
                "dni",
                "name",
                "lastname"
            ]);
        }

        if (request()->filled('status')) {
            $people = $this->withStatus($people, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $people = $this->withSort($people, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($people->with(['event'])->get());

        return $this->returnMany(
            "Consulta realizada con éxito.",
            200,
            $struct['data'],
            $struct['metadata']
        );
    }


    public function show($id)
    {
        $person = Person::query();
        if (request()->has('return_fields')) {
            $person = $person->select(explode(',', request()->return_fields));
        }

        $person->where('id', $id)->first();

        if (is_null($person)) {
            return $this->returnOne(
                "Consulta no encontrada.",
                404,
                null
            );
        }

        return $this->returnOne(
            "Consulta realizada con éxito.",
            200,
            $person
        );
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required',
            'dni' => 'required|unique:people',
            'name' => 'required',
            'lastname' => 'required',
            'email' => 'required|unique:people',
        ]);

        if ($validator->fails()) {
            return $this->returnOne(
                "Error al crear el registro.",
                400,
                $validator->errors()
            );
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
            "name_user_created" => $user->fullname,
        ]);

        return $this->returnOne(
            "Registro actualizado con éxito.",
            201,
            $person
        );
    }

    public function update(Request $request, Person $person)
    {

        $validator = Validator::make($request->all(), [
            'event_id' => 'required',
            'dni' => 'required|unique:people'  . $person->id,
            'name' => 'required',
            'lastname' => 'required',
            'email' => 'required|unique:people' . $person->id,
        ]);


        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al actualizar el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }

        $fields = [
            "event_id",
            "dni",
            "name",
            "lastname",
            "email",
            "phone",
            "address",
            "birthdate",
            "bloodtype",
            "profession",
            "gender",
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $person->$field = $request->$field;
            }
        }

        if (!$person->isDirty()) {
            return $this->returnOne(
                'No se ha realizado cambios.',
                202,
                $person->find($person->id)
            );
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);
        $person->name_user_updated = $user->fullname;
        $person->update();

        return $this->returnOne(
            "Registro actualizado con éxito.",
            200,
            $person->find($person->id)
        );
    }
}
