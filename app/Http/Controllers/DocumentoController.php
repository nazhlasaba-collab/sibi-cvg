<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class DocumentoController extends Controller
{
    /**
     * Consultar documentos con filtros dinámicos.
     * 
     * Parámetros de entrada:
     * - tipo_documento: 'adjudicacion' | 'aclaratorio' (default: adjudicacion)
     * - criterio: 'Visados' | 'No Visados' | 'Registrados' | 'No Registrados' | 
     *             'Protocolizados' | 'No Protocolizados' | 'En Observación' | 'General'
     * - buscar_por: 'ud' | 'comite'
     * - valor_busqueda: El número de UD (ej: 103) o el código de comité (ej: U0004N)
     * - desde: Fecha inicio (opcional, formato Y-m-d)
     * - hasta: Fecha fin (opcional, formato Y-m-d)
     * - page: Número de página (opcional, default: 1)
     * - per_page: Registros por página (opcional, default: 50)
     */
    public function consultar(Request $request): JsonResponse
    {
        // 1. Validar los parámetros de entrada
        $validated = $request->validate([
            'tipo_documento' => 'required|in:adjudicacion,aclaratorio',
            'criterio'       => 'required|in:Visados,No Visados,Registrados,No Registrados,Protocolizados,No Protocolizados,En Observación,General',
            'buscar_por'     => 'required|in:ud,comite',
            'valor_busqueda' => 'required|string|min:1',
            'desde'          => 'nullable|date',
            'hasta'          => 'nullable|date|after_or_equal:desde',
            'per_page'       => 'nullable|integer|min:1|max:200',
        ], [
            'valor_busqueda.required' => 'Debe ingresar el valor de búsqueda (UD o Comité).',
            'valor_busqueda.min'      => 'El valor de búsqueda no puede estar vacío.',
            'criterio.in'             => 'El criterio seleccionado no es válido.',
            'buscar_por.in'           => 'Debe seleccionar UD o Comité.',
        ]);

        // 2. Extraer los valores validados
        $tipoDocumento = $validated['tipo_documento'];
        $criterio      = $validated['criterio'];
        $buscarPor     = $validated['buscar_por'];
        $valorBusqueda = $validated['valor_busqueda'];
        $desde         = $validated['desde'] ?? null;
        $hasta         = $validated['hasta'] ?? null;
        $perPage       = $validated['per_page'] ?? 50;

        // 3. Determinar la tabla según el tipo de documento
        $tablaDocumento = ($tipoDocumento === 'aclaratorio') 
            ? 'documento_aclaratorio' 
            : 'documentos';

        // 4. Subconsulta para obtener el área y precio (solo un registro por solicitud)
        // Usamos DISTINCT ON de PostgreSQL para evitar producto cartesiano
        $subqueryConstTerreno = DB::table('inspeccion as i')
            ->join('inspeccion_parcela as ip', 'ip.idinspeccion', '=', 'i.idinspeccion')
            ->join('parcela as p', 'p.id_parcela', '=', 'ip.id_parcela')
            ->join('cod_catastral as cc', 'cc.id_cod_catastral', '=', 'p.id_cod_catastro')
            ->join('const_terreno as ct', 'ct.idinspeccion', '=', 'i.idinspeccion')
            ->select(
                'i.num_solicitud',
                'ct.area',
                'ct.precio_unitario'
            )
            ->distinct('i.num_solicitud'); // Solo un registro por solicitud

        // 5. Consulta principal (sin JOINs que multiplican filas)
        $query = DB::table("$tablaDocumento as d")
            ->join('solicitud as s', 's.idsolicitud', '=', 'd.num_solicitud')
            ->leftJoin('ctu as c', 'c.id_ctu', '=', 's.id_ctu')
            ->leftJoin('solicitante as sol', 'sol.num_solicitud', '=', 's.idsolicitud')
            ->leftJoin('persona_natural as pn', 'pn.ci_solicitante', '=', 'sol.ci_solicitante')
            ->leftJoin('ubicasolicitud as u', 'u.num_solicitud', '=', 's.idsolicitud')
            ->leftJoin('sector_uds as su', 'su.id_sector_ud', '=', 'u.cod_sector')
            // LEFT JOIN con la subconsulta (no multiplica filas)
            ->leftJoinSub($subqueryConstTerreno, 'ct_sub', function($join) {
                $join->on('ct_sub.num_solicitud', '=', 's.idsolicitud');
            })
            ->select(
                'd.id_documento',
                'd.num_solicitud',
                's.num_solicitud as nro_solicitud',
                's.fecha as fecha_solicitud',
                'c.cod_asocia as comite_codigo',
                'c.nombre as comite_nombre',
                'pn.ci_solicitante as cedula',
                'pn.nombre',
                'pn.apellido',
                'u.manz',
                'u.parcela as nro_parcela',
                'u.sector',
                'su.cod_sector_uds',
                'su.nombre_sector_uds as ud_nombre',
                'd.documento',
                'd.observaciones',
                'd.visado_por',
                'd.fecha_visado',
                'd.enviado_notaria',
                'd.fecha_enviado_notaria',
                'd.fecha_revision',
                'd.protocolizado',
                'd.fecha_gen_documento',
                'ct_sub.area as area_terreno',
                'ct_sub.precio_unitario'
            );

        // 6. Aplicar filtro por Criterio (estado del documento)
        switch ($criterio) {
            case 'Visados':
                $query->whereNotNull('d.visado_por')
                      ->where('d.visado_por', '<>', '');
                break;
            case 'No Visados':
                $query->where(function($q) {
                    $q->whereNull('d.visado_por')
                      ->orWhere('d.visado_por', '');
                });
                break;
            case 'Registrados':
                $query->whereNotNull('d.fecha_enviado_notaria');
                break;
            case 'No Registrados':
                $query->whereNull('d.fecha_enviado_notaria');
                break;
            case 'Protocolizados':
                $query->where('d.protocolizado', 'S');
                break;
            case 'No Protocolizados':
                $query->where(function($q) {
                    $q->where('d.protocolizado', 'N')
                      ->orWhereNull('d.protocolizado');
                });
                break;
            case 'En Observación':
                $query->whereNotNull('d.observaciones')
                      ->where('d.observaciones', '<>', '');
                break;
            case 'General':
            default:
                // No aplicar filtro adicional (trae todos)
                break;
        }

        // 7. Aplicar filtro por Buscar Por (UD o Comité) - SIEMPRE OBLIGATORIO
        if ($buscarPor === 'ud') {
            $query->where(function($q) use ($valorBusqueda) {
                $q->where('su.cod_sector_uds', '=', $valorBusqueda)
                  ->orWhere('su.id_sector_ud', '=', $valorBusqueda)
                  ->orWhere('u.cod_sector', '=', $valorBusqueda);
            });
        } elseif ($buscarPor === 'comite') {
            $query->where(function($q) use ($valorBusqueda) {
                $q->where('c.cod_asocia', '=', $valorBusqueda)
                  ->orWhere('c.nombre', 'LIKE', "%{$valorBusqueda}%");
            });
        }

        // 8. Aplicar filtro por rango de fechas (opcional)
        if ($desde) {
            $query->whereDate('d.fecha_gen_documento', '>=', $desde);
        }
        if ($hasta) {
            $query->whereDate('d.fecha_gen_documento', '<=', $hasta);
        }

        // 9. Ordenar y paginar
        $resultados = $query->orderBy('d.fecha_gen_documento', 'desc')
                            ->orderBy('s.num_solicitud')
                            ->paginate($perPage);

        // 10. Devolver JSON paginado
        return response()->json([
            'success' => true,
            'filtros' => [
                'tipo_documento' => $tipoDocumento,
                'criterio'       => $criterio,
                'buscar_por'     => $buscarPor,
                'valor_busqueda' => $valorBusqueda,
                'desde'          => $desde,
                'hasta'          => $hasta,
            ],
            'paginacion' => [
                'total_registros' => $resultados->total(),
                'per_page'        => $resultados->perPage(),
                'current_page'    => $resultados->currentPage(),
                'last_page'       => $resultados->lastPage(),
                'from'            => $resultados->firstItem(),
                'to'              => $resultados->lastItem(),
            ],
            'data' => $resultados->items()
        ], 200);
    }
}