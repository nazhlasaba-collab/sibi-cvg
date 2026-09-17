<?php

namespace App\Http\Controllers;

use App\Http\Traits\ResponseTrait;
use App\Models\Persona;
use App\Models\PersonaJuridica;
use App\Models\PersonaNatural;
use Illuminate\Http\Request;

class PersonalController extends Controller
{
    use ResponseTrait;

    public function prueba()
    {
        return $this->returnOne(
            'Operación exitosa',
            200,
            [
                "prueba" => "hola"
            ]
        );
    }

    public function index(Request $request)
    {
        $buscar = $request->input('buscar');

        $personas = Persona::with(['natural', 'juridica'])
            ->when($buscar, fn ($q) => $q->where('ci_persona', 'ILIKE', "%{$buscar}%"))
            ->orderBy('ci_persona')
            ->paginate(15);

        return $this->returnOne(
            'Listado de personas',
            200,
            $personas
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ci_persona'   => 'required|max:15',
            'tipo_persona' => 'required|max:20',
            'nombre'       => 'required|max:50',
            'apellido'     => 'required|max:50',
        ]);

        $persona = Persona::create([
            'ci_persona'   => $data['ci_persona'],
            'tipo_persona' => $data['tipo_persona'],
        ]);

        if ($data['tipo_persona'] === 'N') {
            PersonaNatural::create([
                'ci_solicitante' => $data['ci_persona'],
                'nombre'         => $data['nombre'],
                'apellido'       => $data['apellido'],
            ]);
        }

        // Recargamos con relaciones para devolver el objeto completo
        $persona->load(['natural', 'juridica']);

        return $this->returnOne(
            'Persona registrada correctamente.',
            201,
            $persona
        );
    }

    public function show($ci)
    {
        $persona = Persona::with(['natural', 'juridica'])
            ->where('ci_persona', $ci)
            ->first();

        if (!$persona) {
            return $this->returnOne('Persona no encontrada', 404, null);
        }

        return $this->returnOne(
            'Detalle de persona',
            200,
            $persona
        );
    }

    public function update(Request $request, $ci)
    {
        $persona = Persona::where('ci_persona', $ci)->first();

        if (!$persona) {
            return $this->returnOne('Persona no encontrada', 404, null);
        }

        $data = $request->validate([
            'tipo_persona' => 'required|max:20',
            'nombre'       => 'required|max:50',
            'apellido'     => 'required|max:50',
        ]);

        $persona->update(['tipo_persona' => $data['tipo_persona']]);

        if ($persona->natural) {
            $persona->natural->update([
                'nombre'   => $data['nombre'],
                'apellido' => $data['apellido'],
            ]);
        }

        $persona->load(['natural', 'juridica']);

        return $this->returnOne(
            'Persona actualizada.',
            200,
            $persona
        );
    }

    public function destroy($ci)
    {
        $persona = Persona::where('ci_persona', $ci)->first();

        if (!$persona) {
            return $this->returnOne('Persona no encontrada', 404, null);
        }

        $persona->natural?->delete();
        $persona->juridica?->delete();
        $persona->delete();

        return $this->returnOne(
            'Persona eliminada.',
            200,
            null
        );
    }
}