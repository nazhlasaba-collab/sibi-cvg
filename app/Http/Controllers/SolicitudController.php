<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSolicitudRequest;
use App\Http\Requests\UpdateSolicitudRequest;
use App\Http\Resources\SolicitudResource;
use App\Models\EstatusSolicitud;
use App\Models\Persona;
use App\Models\PersonaJuridica;
use App\Models\PersonaNatural;
use App\Models\Requisito;
use App\Models\RequisitoSol;
use App\Models\Solicitante;
use App\Models\Solicitud;
use App\Models\UbicacionSolicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SolicitudController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $query = Solicitud::query()->with([
        'solicitante.personaNatural',
        'solicitante.personaJuridica',
        'estatusActual.estatus',
        'ubicacion.sectorUd.parroquia.municipio.estado',
        'ubicacion.codCatastrales',
        'ctu',
    ]);

    $tipoBusqueda = $request->query('tipo_busqueda');
    $valor        = $request->query('valor');
    $fechaDesde   = $request->query('fecha_desde');
    $fechaHasta   = $request->query('fecha_hasta');

    if ($tipoBusqueda) {
        switch ($tipoBusqueda) {

            // --- Adjudicatario (Cédula) ---
            case 'adjudicatario':
                if ($valor) {
                    $query->whereHas('solicitante', function ($q) use ($valor) {
                        $q->where('ci_solicitante', 'ILIKE', "%{$valor}%");
                    });
                }
                break;

    case 'nombre_apellido':
    if ($valor) {
        // Dividir el valor por espacios (soporta múltiples espacios)
        $palabras = preg_split('/\s+/', trim($valor));
        // Filtrar palabras vacías
        $palabras = array_filter($palabras, fn($p) => strlen($p) > 0);

        $query->where(function ($w) use ($palabras) {
            // Búsqueda en persona natural
            $w->whereHas('solicitante.personaNatural', function ($q) use ($palabras) {
                foreach ($palabras as $palabra) {
                    $q->where(function ($sub) use ($palabra) {
                        $sub->where('nombre', 'ILIKE', "%{$palabra}%")
                            ->orWhere('apellido', 'ILIKE', "%{$palabra}%");
                    });
                }
            })
            // Búsqueda en persona jurídica (razón social)
            ->orWhereHas('solicitante.personaJuridica', function ($q) use ($palabras) {
                foreach ($palabras as $palabra) {
                    $q->where(function ($sub) use ($palabra) {
                        $sub->where('razon_social', 'ILIKE', "%{$palabra}%")
                            ->orWhere('nombre_empresa', 'ILIKE', "%{$palabra}%");
                    });
                }
            });
        });
    }
    break;
            // --- Código Catastral ---
            case 'codigo_catastral':
                if ($valor) {
                    $query->whereHas('ubicacion.codCatastrales', function ($q) use ($valor) {
                        $codigoCompleto = "COALESCE(amb,'') || '-' || COALESCE(manz,'') || '-' || "
                                        . "COALESCE(par,'') || '-' || COALESCE(sbp,'') || '-' || "
                                        . "COALESCE(niv,'') || '-' || COALESCE(und,'')";
                        $q->whereRaw("{$codigoCompleto} ILIKE ?", ["%{$valor}%"]);
                    });
                }
                break;

            // --- Unidad de Desarrollo ---
            case 'unidad_desarrollo':
                if ($valor) {
                    $query->whereHas('ubicacion.sectorUd', function ($q) use ($valor) {
                        $q->where('nombre_sector_uds', 'ILIKE', "%{$valor}%")
                          ->orWhere('cod_sector_uds', 'ILIKE', "%{$valor}%");
                    });
                }
                break;

            // --- Comité / Asociación (CTU) ---
            case 'comite_asociacion':
                if ($valor) {
                    $query->whereHas('ctu', function ($q) use ($valor) {
                        $q->where('nombre', 'ILIKE', "%{$valor}%")
                          ->orWhere('cod_asocia', 'ILIKE', "%{$valor}%");
                    });
                }
                break;

            // --- Fecha (desde / hasta) ---
            case 'fecha':
                if ($fechaDesde && $fechaHasta) {
                    $query->whereBetween('fecha', [$fechaDesde, $fechaHasta]);
                } elseif ($fechaDesde) {
                    $query->whereDate('fecha', '>=', $fechaDesde);
                } elseif ($fechaHasta) {
                    $query->whereDate('fecha', '<=', $fechaHasta);
                }
                break;
        }
    } else {
        // Búsqueda general por defecto
        if ($q = $request->query('buscar')) {
            $query->where(function ($w) use ($q) {
                $w->where('num_solicitud', 'ILIKE', "%{$q}%")
                  ->orWhere('observacion_soli', 'ILIKE', "%{$q}%");
            });
        }
    }

    // Filtros adicionales
    if ($tipo = $request->query('tipo_solicitud')) {
        $query->where('tipo_solicitud', $tipo);
    }
    if ($idCtu = $request->query('id_ctu')) {
        $query->where('id_ctu', $idCtu);
    }
    if ($idEstatus = $request->query('id_estatus')) {
        $query->whereHas('estatusActual', fn ($w) => $w->where('id_estatus', $idEstatus));
    }

    $perPage     = (int) $request->query('per_page', 15);
    $solicitudes = $query->orderByDesc('fecha')->paginate($perPage);

    return response()->json([
        'success' => true,
        'data'    => SolicitudResource::collection($solicitudes->items()),
        'meta'    => [
            'total'        => $solicitudes->total(),
            'per_page'     => $solicitudes->perPage(),
            'current_page' => $solicitudes->currentPage(),
            'last_page'    => $solicitudes->lastPage(),
        ],
    ]);
}

    /**
     * GET /api/v1/solicitudes/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;

        $solicitud = Solicitud::with([
            'solicitante.personaNatural',
            'solicitante.personaJuridica',
            'estatusActual.estatus',
            'historialEstatus.estatus',
            'requisitos.requisito',
            'ubicacion.sectorUd.parroquia.municipio.estado',
            'inspecciones',
            'documentos',
            'ctu',
        ])->find($id);

        if (!$solicitud) {
            return response()->json([
                'success' => false,
                'message' => 'Solicitud no encontrada',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new SolicitudResource($solicitud),
        ]);
    }

    /**
     * POST /api/v1/solicitudes
     */
    public function store(StoreSolicitudRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();

            $solicitud = Solicitud::create([
                'num_solicitud'    => $data['num_solicitud'],
                'tipo_regul'       => $data['tipo_regul'] ?? null,
                'forma_adjudica'   => $data['forma_adjudica'] ?? null,
                'fecha'            => $data['fecha'] ?? now()->toDateString(),
                'observacion_soli' => $data['observacion_soli'] ?? null,
                'tipo_solicitud'   => $data['tipo_solicitud'],
                'id_ctu'           => $data['id_ctu'] ?? null,
                'fecha_reginicio'  => $data['fecha_reginicio'] ?? now()->toDateString(),
                'id_usuario'       => $data['id_usuario'] ?? null,
            ]);

            if (!empty($data['ubicacion'])) {
                UbicacionSolicitud::create([
                    'num_solicitud'  => $solicitud->idsolicitud,
                    'cod_sector'     => $data['ubicacion']['cod_sector'] ?? null,
                    'manz'           => $data['ubicacion']['manz'] ?? null,
                    'parcela'        => $data['ubicacion']['parcela'] ?? null,
                    'sector'         => $data['ubicacion']['sector'] ?? null,
                    'desc_direccion' => $data['ubicacion']['desc_direccion'] ?? null,
                    'tipo_parcela'   => $data['ubicacion']['tipo_parcela'] ?? null,
                ]);
            }

            if (!empty($data['requisitos'])) {
                foreach ($data['requisitos'] as $idReq) {
                    RequisitoSol::create([
                        'id_requisitos' => $idReq,
                        'num_solicitud' => $solicitud->idsolicitud,
                        'id_usuario'    => $data['id_usuario'] ?? null,
                    ]);
                }
            }

            DB::commit();

            $solicitud->load([
                'solicitante.personaNatural',
                'solicitante.personaJuridica',
                'ubicacion.sectorUd.parroquia.municipio.estado',
                'requisitos.requisito',
                'ctu',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Solicitud creada correctamente',
                'data'    => new SolicitudResource($solicitud),
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear solicitud: '.$e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la solicitud',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * PUT/PATCH /api/v1/solicitudes/{id}
     */
    public function update(UpdateSolicitudRequest $request, $id): JsonResponse
    {
        $id = (int) $id;

        $solicitud = Solicitud::find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'No encontrada'], 404);
        }

        $solicitud->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Solicitud actualizada',
            'data'    => new SolicitudResource($solicitud->fresh()),
        ]);
    }

    /**
     * DELETE /api/v1/solicitudes/{id}
     */
    public function destroy($id): JsonResponse
    {
        $id = (int) $id;

        $solicitud = Solicitud::find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'No encontrada'], 404);
        }

        DB::beginTransaction();
        try {
            Solicitante::where('num_solicitud', $id)->delete();
            UbicacionSolicitud::where('num_solicitud', $id)->delete();
            RequisitoSol::where('num_solicitud', $id)->delete();
            EstatusSolicitud::where('num_solicitud', $id)->delete();
            $solicitud->delete();

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Solicitud eliminada']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/v1/solicitudes/estadisticas
     */
    public function estadisticas(): JsonResponse
    {
        $porEstatus = DB::table('solicitud as s')
            ->leftJoin('estatus_solicitud as es', 'es.num_solicitud', '=', 's.idsolicitud')
            ->leftJoin('estatus as e', 'e.id_estatus', '=', 'es.id_estatus')
            ->select('e.nombre_estatus', DB::raw('COUNT(DISTINCT s.idsolicitud) as total'))
            ->groupBy('e.nombre_estatus')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total'       => Solicitud::count(),
                'por_estatus' => $porEstatus,
            ],
        ]);
    }

    /**
     * POST /api/v1/solicitudes/{id}/solicitante
     * Crea (si no existe) y asocia un solicitante a una solicitud.
     */
    public function asociarSolicitante(Request $request, $id): JsonResponse
    {
        $request->validate([
            'ci_solicitante' => 'required|string|max:12',
            'tipo_persona'   => 'required|in:N,J',

            'nombre'         => 'required_if:tipo_persona,N|string|max:50',
            'apellido'       => 'required_if:tipo_persona,N|string|max:50',
            'estado_civil'   => 'nullable|string|max:20',
            'sexo'           => 'nullable|string|max:20',
            'nacionalidad'   => 'nullable|string|max:20',
            'fecha_nac'      => 'nullable|date',
            'profesion'      => 'nullable|string|max:50',
            'rif_nac'        => 'nullable|string|max:1',
            'rif_solicitante'=> 'nullable|string|max:9',

            'razon_social'   => 'required_if:tipo_persona,J|string|max:150',
            'nombre_empresa' => 'nullable|string|max:150',
            'tipo_empresa'   => 'nullable|string|max:25',
            'direccion_fiscal' => 'nullable|string|max:150',
            'ci_repre_legal' => 'nullable|string|max:12|exists:representante_legal,ci_repre_legal',

            'telefono'       => 'nullable|string|max:30',
            'direccion'      => 'nullable|string|max:250',
            'otra_direccion' => 'nullable|string|max:250',
            'id_usuario'     => 'nullable|integer|exists:seg_usuarios,id_usuario',
        ]);

        $id = (int) $id;

        $solicitud = Solicitud::find($id);
        if (!$solicitud) {
            return response()->json([
                'success' => false,
                'message' => 'Solicitud no encontrada',
            ], 404);
        }

        if ($solicitud->solicitante) {
            return response()->json([
                'success' => false,
                'message' => 'La solicitud ya tiene un solicitante asociado',
            ], 409);
        }

        DB::beginTransaction();
        try {
            $ci     = $request->ci_solicitante;
            $tipo   = $request->tipo_persona;
            $creada = false;

            $persona = Persona::find($ci);

            if (!$persona) {
                Persona::create([
                    'ci_persona'   => $ci,
                    'tipo_persona' => $tipo,
                ]);
                $creada = true;

                if ($tipo === 'N') {
                    PersonaNatural::create([
                        'ci_solicitante'  => $ci,
                        'nombre'          => $request->nombre,
                        'apellido'        => $request->apellido,
                        'estado_civil'    => $request->estado_civil,
                        'direccion'       => $request->direccion,
                        'otra_direccion'  => $request->otra_direccion,
                        'nacionalidad'    => $request->nacionalidad,
                        'profesion'       => $request->profesion,
                        'telefono'        => $request->telefono,
                        'sexo'            => $request->sexo,
                        'fecha_nac'       => $request->fecha_nac,
                        'id_usuario'      => $request->id_usuario,
                        'rif_nac'         => $request->rif_nac,
                        'rif_solicitante' => $request->rif_solicitante,
                    ]);
                } else {
                    PersonaJuridica::create([
                        'rif_solicitante'  => $ci,
                        'nombre_empresa'   => $request->nombre_empresa,
                        'direccion_fiscal' => $request->direccion_fiscal,
                        'telefono'         => $request->telefono,
                        'razon_social'     => $request->razon_social,
                        'tipo_empresa'     => $request->tipo_empresa,
                        'ci_repre_legal'   => $request->ci_repre_legal,
                    ]);
                }
            } else {
                if ($persona->tipo_persona !== $tipo) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'La persona ya existe pero con otro tipo (N/J)',
                    ], 409);
                }
            }

            $solicitante = Solicitante::create([
                'num_solicitud'  => $solicitud->idsolicitud,
                'ci_solicitante' => $ci,
            ]);

            DB::commit();

            $solicitante->load('personaNatural', 'personaJuridica');

            return response()->json([
                'success'        => true,
                'message'        => $creada
                    ? 'Persona registrada y asociada como solicitante'
                    : 'Solicitante asociado correctamente',
                'persona_creada' => $creada,
                'data'           => $solicitante,
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al asociar solicitante: '.$e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al asociar el solicitante',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/v1/solicitudes/{id}/expediente
     * Devuelve el expediente con todos los requisitos y su estado.
     */
    public function expediente($id): JsonResponse
    {
        $id = (int) $id;

        $solicitud = Solicitud::with([
            'solicitante.personaNatural',
            'solicitante.personaJuridica',
            'documentos',
            'inspecciones',
        ])->find($id);

        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada'], 404);
        }

        if (!$solicitud->solicitante) {
            return response()->json([
                'success' => false,
                'message' => 'Debe registrar un solicitante antes de acceder al expediente',
                'code'    => 'SOLICITANTE_REQUERIDO',
            ], 409);
        }

        $tipoPersona = $solicitud->solicitante->personaNatural ? 'N' : 'J';

        // Catálogo aplicable: los de su tipo + los comunes ('T')
        $catalogo = Requisito::where(function ($q) use ($tipoPersona) {
                $q->where('tipo_persona', $tipoPersona)
                  ->orWhere('tipo_persona', 'T');
            })
            ->orderBy('id_requisitos')
            ->get();

        // Requisitos marcados para esta solicitud
        $marcados = RequisitoSol::where('num_solicitud', $id)
            ->get()
            ->keyBy('id_requisitos');

        $requisitos = $catalogo->map(function ($req) use ($marcados) {
            $marcado = $marcados->get($req->id_requisitos);
            return [
                'id_requisitos' => $req->id_requisitos,
                'nombre'        => $req->requisitos,
                'indispensable' => $req->indispensable === 't',
                'tipo_persona'  => $req->tipo_persona,
                'consignado'    => (bool) $marcado,
                'id_usuario'    => $marcado->id_usuario ?? null,
            ];
        });

        $faltantes = $requisitos
            ->filter(fn ($r) => $r['indispensable'] && !$r['consignado'])
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'solicitud'  => new SolicitudResource($solicitud),
                'requisitos' => $requisitos,
                'todos_obligatorios_consignados' => $faltantes->isEmpty(),
                'obligatorios_pendientes'        => $faltantes,
            ],
        ]);
    }

    /**
     * POST /api/v1/solicitudes/{id}/requisitos/{idRequisito}
     * Marca un requisito como consignado (INSERT en requisitos_sol).
     */
    public function marcarRequisito(Request $request, $id, $idRequisito): JsonResponse
    {
        $id          = (int) $id;
        $idRequisito = (int) $idRequisito;

        $request->validate([
            'id_usuario' => 'nullable|integer|exists:seg_usuarios,id_usuario',
        ]);

        $solicitud = Solicitud::with('solicitante')->find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada'], 404);
        }

        if (!$solicitud->solicitante) {
            return response()->json([
                'success' => false,
                'message' => 'Debe registrar un solicitante antes de marcar requisitos',
                'code'    => 'SOLICITANTE_REQUERIDO',
            ], 409);
        }

        $requisito = Requisito::find($idRequisito);
        if (!$requisito) {
            return response()->json([
                'success' => false,
                'message' => 'Requisito no existe en el catálogo',
            ], 404);
        }

        // Validar que el requisito aplique al tipo de persona
        $tipoPersona = $solicitud->solicitante->personaNatural ? 'N' : 'J';
        if (!in_array($requisito->tipo_persona, [$tipoPersona, 'T'])) {
            return response()->json([
                'success' => false,
                'message' => 'Este requisito no aplica al tipo de solicitante',
            ], 422);
        }

        $existe = RequisitoSol::where('num_solicitud', $id)
            ->where('id_requisitos', $idRequisito)
            ->exists();

        if ($existe) {
            return response()->json([
                'success' => false,
                'message' => 'El requisito ya está marcado como consignado',
            ], 409);
        }

        $requisitoSol = RequisitoSol::create([
            'id_requisitos' => $idRequisito,
            'num_solicitud' => $id,
            'id_usuario'    => $request->id_usuario,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Requisito marcado como consignado',
            'data'    => $requisitoSol->load('requisito'),
        ], 201);
    }

    /**
     * DELETE /api/v1/solicitudes/{id}/requisitos/{idRequisito}
     * Desmarca un requisito (DELETE en requisitos_sol).
     */
    public function desmarcarRequisito($id, $idRequisito): JsonResponse
    {
        $id          = (int) $id;
        $idRequisito = (int) $idRequisito;

        $solicitud = Solicitud::with('solicitante')->find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'Solicitud no encontrada'], 404);
        }

        if (!$solicitud->solicitante) {
            return response()->json([
                'success' => false,
                'message' => 'Debe registrar un solicitante primero',
                'code'    => 'SOLICITANTE_REQUERIDO',
            ], 409);
        }

        $eliminados = RequisitoSol::where('num_solicitud', $id)
            ->where('id_requisitos', $idRequisito)
            ->delete();

        if ($eliminados === 0) {
            return response()->json([
                'success' => false,
                'message' => 'El requisito no estaba marcado',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Requisito desmarcado',
        ]);
    }

    /**
     * POST /api/v1/solicitudes/{id}/estatus
     * Cambia el estatus validando que no falten requisitos indispensables.
     */
    public function cambiarEstatus(Request $request, $id): JsonResponse
    {
        $id = (int) $id;

        $request->validate([
            'id_estatus'  => 'required|integer|exists:estatus,id_estatus',
            'observacion' => 'nullable|string',
        ]);

        $solicitud = Solicitud::with(['solicitante.personaNatural', 'solicitante.personaJuridica'])
            ->find($id);

        if (!$solicitud) {
            return response()->json(['success' => false, 'message' => 'No encontrada'], 404);
        }

        if (!$solicitud->solicitante) {
            return response()->json([
                'success' => false,
                'message' => 'Debe registrar un solicitante antes de cambiar el estatus',
                'code'    => 'SOLICITANTE_REQUERIDO',
            ], 409);
        }

        $tipoPersona = $solicitud->solicitante->personaNatural ? 'N' : 'J';

        $catalogoIndispensables = Requisito::where(function ($q) use ($tipoPersona) {
                $q->where('tipo_persona', $tipoPersona)
                  ->orWhere('tipo_persona', 'T');
            })
            ->where('indispensable', 't')
            ->get();

        $marcados = RequisitoSol::where('num_solicitud', $id)
            ->pluck('id_requisitos');

        $faltantes = $catalogoIndispensables
            ->filter(fn ($req) => !$marcados->contains($req->id_requisitos))
            ->pluck('requisitos')
            ->values();

        if ($faltantes->isNotEmpty()) {
            return response()->json([
                'success'   => false,
                'message'   => 'Faltan requisitos indispensables por consignar',
                'code'      => 'REQUISITOS_FALTANTES',
                'faltantes' => $faltantes,
            ], 409);
        }

        $registro = EstatusSolicitud::create([
            'num_solicitud' => $id,
            'id_estatus'    => $request->id_estatus,
            'fecha'         => now()->toDateString(),
            'observacion'   => $request->observacion,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Estatus actualizado',
            'data'    => $registro->load('estatus'),
        ], 201);
    }
}