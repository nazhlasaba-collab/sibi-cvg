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
use App\Models\Person;

class PersonController extends ApiController
{
    public function index()
    {

        $people = Person::query();
        if (request()->has('return_fields')) {
            $people = $people->select(explode(',', request()->return_fields));
        }

        if (request()->has('search')) {
            $people = $this->withSearch($people, ['prim_nombre', 'seg_nombre', 'prim_apellido', 'seg_apellido']);
        }

        if (request()->filled('status')) {
            $people = $this->withStatus($people, request()->status);
        }

        if (request()->has('sort') || request()->has('sort_by')) {
            $people = $this->withSort($people, request()->has('sort_by') ? request()->sort_by : $this::ID, request()->has('sort') ? request()->sort : $this::ASC);
        }

        $struct = $this->getStruct($people->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }


    public function show($id)
    {
        $person = Person::query();
        if (request()->has('return_fields')) {
            $person = $person->select(explode(',', request()->return_fields));
        }

        $person->where('id', $id);

        if (is_null($person->first())) {
            return $this->returnOne("Consulta no encontrada.", 404, null);
        }

        return $this->returnOne("Consulta realizada con éxito.", 200, $person->first());
    }


    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'prim_nombre' => 'required|unique:rrhh.people|max:255',
            'direccion' => 'required|max:255',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al crear el registro.", 400, $validator->errors());
        }

        $person = Person::create([
            'prim_nombre' => $request->prim_nombre,
            'seg_nombre' => $request->seg_nombre,
            'prim_apellido' => $request->prim_apellido,
            'seg_apellido' => $request->seg_apellido,
            'sexo' => $request->sexo,
            'telf_hab' => $request->telf_hab,
            'telf_mov' => $request->telf_mov,
            'fecha_nac' => $request->fecha_nac,
            'lugar_nac' => $request->lugar_nac,
            'direccion' => $request->direccion,
            'name_user_updated' => auth()->user()->name
        ]);

        return $this->returnOne("Registro actualizado con éxito.", 201, $person);
    }

    public function update(Request $request, Person $person)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'unique:rrhh.people,nombre,'.$person->id.'|max:255',
            'direccion' => 'max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => "Error al actualizar el registro.",
                'code' => 400,
                'data' => $validator->errors(),
            ]);
        }
        if ($request->has('prim_nombre') && $request->filled('prim_nombre')) {
            $person->prim_nombre = $request->prim_nombre;
        }
        if ($request->has('seg_nombre') && $request->filled('seg_nombre')) {
            $person->seg_nombre = $request->seg_nombre;
        }
        if ($request->has('prim_apellido') && $request->filled('prim_apellido')) {
            $person->prim_apellido = $request->prim_apellido;
        }
        if ($request->has('seg_apellido') && $request->filled('seg_apellido')) {
            $person->seg_apellido = $request->seg_apellido;
        }
        if ($request->has('sexo') && $request->filled('sexo')) {
            $person->sexo = $request->sexo;
        }
        if ($request->has('telf_hab') && $request->filled('telf_hab')) {
            $person->telf_hab = $request->telf_hab;
        }
        if ($request->has('telf_mov') && $request->filled('telf_mov')) {
            $person->telf_mov = $request->telf_mov;
        }
        if ($request->has('fecha_nac') && $request->filled('fecha_nac')) {
            $person->fecha_nac = $request->fecha_nac;
        }
        if ($request->has('lugar_nac') && $request->filled('lugar_nac')) {
            $person->lugar_nac = $request->lugar_nac;
        }
        if ($request->has('direccion') && $request->filled('direccion')) {
            $person->direccion = $request->direccion;
        }
        if ($request->has('status') && $request->filled('status')) {
            $person->status = $request->status;
        }
        if (!$person->isDirty()) {
            return $this->returnOne(__('NoChangeMessage'), 202, $person);
        }
        $person->name_user_updated = auth()->user()->name;
        $person->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $person);
    }


    public function status_change(Request $request, Person $person)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne("Error al actualizar el registro.", 400, $validator->errors());
        }
        $person->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $person->name_user_updated = auth()->user()->name;
        $person->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $person);
    }


    public function principal_change(Request $request, Person $person)
    {

        if ($person->principal == self::ACTIVE) {
            $person->principal = self::INACTIVE;
        } else {
            Person::where('principal', self::ACTIVE)->update(['principal' => self::INACTIVE]);

            $person->principal = self::ACTIVE;
        }

        $person->name_user_updated = auth()->user()->name;
        $person->update();
        return $this->returnOne("Registro actualizado con éxito.", 200, $person);
    }
}
