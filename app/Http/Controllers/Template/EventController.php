<?php

namespace App\Http\Controllers\Template;

use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use App\Models\Template\Event;
use Illuminate\Support\Facades\Validator;

class EventController extends ApiController
{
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

        return $this->returnMany(
            "Consulta realizada con éxito.",
            200,
            $struct['data'],
            $struct['metadata']
        );
    }

    public function show($id)
    {
        $query = Event::query();

        if (request()->has('return_fields')) {
            $query->select(explode(',', request()->return_fields));
        }

        $event = $query->where('id', $id)->first();

        if (!$event) {
            return $this->returnOne("Evento no encontrado.", 404, null);
        }

        return $this->returnOne(
            "Consulta realizada con éxito.",
            200,
            $event
        );
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:events',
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

        $event = Event::create([
            "name" => $request->name,
            "description" => $request->description,
            "date_init" => $request->date_init,
            "date_end" => $request->date_end,
            "hour_init" => $request->hour_init,
            "hour_end" => $request->hour_end,
            "name_user_created" => $user->fullname,
        ]);

        return $this->returnOne(
            "Registro actualizado con éxito.",
            201,
            $event
        );
    }

    public function update(Request $request, Event $event)
    {
        $validator = Validator::make($request->all(), [
            "name" => "required|unique:events,name,{$event->id}"
        ]);

        if ($validator->fails()) {
            return $this->returnOne(
                "Error al crear el registro.",
                400,
                $validator->errors()
            );
        }

        $fields = [
            "name",
            "description",
            "date_init",
            "date_end",
            "hour_init",
            "hour_end",
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $event->$field = $request->$field;
            }
        }

        if (!$event->isDirty()) {
            return $this->returnOne(
                'No se ha realizado cambios.',
                202,
                $event->find($event->id)
            );
        }

        $token = $request->bearerToken();
        $user = $this->user_token($token);
        $event->name_user_updated = $user->fullname;
        $event->update();

        return $this->returnOne(
            "Registro actualizado con éxito.",
            200,
            $event->find($event->id)
        );
    }

    public function status_change(Request $request, Event $event)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->returnOne(
                "Error al actualizar el registro.",
                400,
                $validator->errors()
            );
        }
        $token = $request->bearerToken();
        $user = $this->user_token($token);

        $event->status = ApiController::isTrue($request->status) ? self::ACTIVE : self::INACTIVE;
        $event->name_user_updated = $user->fullname;

        $event->update();

        return $this->returnOne(
            "Registro actualizado con éxito.",
            200,
            $event
        );
    }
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

        return $this->returnOne(
            "Registro actualizado con éxito.",
            200,
            $event
        );
    }
}
