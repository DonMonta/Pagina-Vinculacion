<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Bitacora;
use App\Models\Invi_campos_plantilla;
use App\Models\Invi_convocatoria;
use App\Models\Invi_habilitaciones_informes;
use App\Models\Invi_informe_actividades_docentes;
use App\Models\Invi_informe_actividades_seguimiento;
use App\Models\Invi_informe_asistencia_estudiantes;
use App\Models\Invi_informe_beneficiarios;
use App\Models\Invi_informe_evaluaciones_rubrica;
use App\Models\Invi_informe_evidencias;
use App\Models\Invi_informes;
use App\Models\Invi_proyectos;
use App\Models\Invi_proyectos_formatos;
use App\Models\Invi_respuestas_manuales_formato;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;


class SeguimientoProyectosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
         
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    
    /**
     * Catálogos filtrados para Vinculación:
     * - Convocatorias con tipo_convocatoria = 'VINCULACIÓN'
     * - Periodos lectivos
     * - Años disponibles
     */
    public function catalogos()
    {
        $convocatorias = Invi_convocatoria::where('tipo_convocatoria', 'VINCULACIÓN')
            ->orderByDesc('id_convocatoria')
            ->get();

        $periodos = DB::table('periodolectivo')
            ->orderByDesc('idper')
            ->get();

        $anioActual = (int) Carbon::now()->year;
        $anios = range($anioActual + 1, $anioActual - 4);

        return response()->json([
            'convocatorias' => $convocatorias,
            'periodos'      => $periodos,
            'anios'         => $anios,
            'mes_actual'    => (int) Carbon::now()->month,
            'anio_actual'   => $anioActual,
        ]);
    }

    /**
     * Lista proyectos aprobados (proyect_aprobado = 1) de convocatorias de VINCULACIÓN
     * que ya tienen al menos un formato asignado, calculando:
     * - Barra de progreso según filtro (mes, periodo o año)
     * - Estado y porcentaje de llenado del mes actual
     * - Estado de cada formato asignado
     */
    public function proyectosConAvance(Request $request)
    {
        // 1. Cerrar automáticamente habilitaciones cuya fecha límite ya venció
        $this->sincronizarEstadosVencidos();

        $perPage = (int) $request->input('per_page', 10);
        $search = trim((string) $request->input('search_query', ''));
        $idConvocatoria = $request->input('id_convocatoria');
        $idPer = $request->input('idper');
        $anio = $request->input('anio');
        $mes = $request->input('mes');

        $mesActual = (int) Carbon::now()->month;
        $anioActual = (int) Carbon::now()->year;

        $query = Invi_proyectos::with([
            'invi_convocatoria',
            'invi_detalle_integrante.informacionPersonalD',
            'invi_detalle_integrante.funciones',
            'invi_proyectos_formatos' => function ($q) {
                $q->with([
                    'plantilla',
                    'habilitaciones.periodoLectivo',
                ]);
            },
        ])
            ->where('proyect_aprobado', 1)
            ->whereHas('invi_convocatoria', function ($q) {
                $q->where('tipo_convocatoria', 'VINCULACIÓN');
            })
            ->whereHas('invi_proyectos_formatos');

        if (!empty($idConvocatoria)) {
            $query->where('id_convocatoria', $idConvocatoria);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('proyect_nombre', 'LIKE', "%{$search}%")
                    ->orWhere('proyect_titulo', 'LIKE', "%{$search}%")
                    ->orWhere('proyect_cod', 'LIKE', "%{$search}%");
            });
        }

        $paginated = $query->orderByDesc('proyect_id')->paginate($perPage);

        $itemsTransformados = collect($paginated->items())->map(function ($proyecto) use ($idPer, $anio, $mes, $mesActual, $anioActual) {
            $todasHabilitaciones = collect();

            $formatosDetalle = $proyecto->invi_proyectos_formatos->map(function ($pf) use (&$todasHabilitaciones) {
                foreach ($pf->habilitaciones as $hab) {
                    $hab->porcentaje_llenado = $this->calcularPorcentajeLlenado($hab);
                    $hab->puede_eliminar = !$this->habilitacionTieneContenido($hab);
                    $todasHabilitaciones->push($hab);
                }

                $ultimaHab = $pf->habilitaciones->first();

                return [
                    'id_proyecto_formato' => $pf->id_proyecto_formato,
                    'id_plantilla'        => $pf->id_plantilla,
                    'codigo_formato'      => $pf->plantilla->codigo_formato ?? 'S/C',
                    'nombre_formato'      => $pf->plantilla->nombre_formato ?? 'Formato sin nombre',
                    'version'             => $pf->plantilla->version ?? '1.0',
                    'estado_llenado'      => $ultimaHab ? $ultimaHab->estado : ($pf->estado_llenado ?: 'PENDIENTE'),
                    'puede_eliminar'      => !$this->asignacionFormatoTieneContenido($pf),
                    'ultima_habilitacion' => $ultimaHab,
                    'historial'           => $pf->habilitaciones,
                ];
            });

            // Filtrar habilitaciones según el criterio elegido (Mes, Periodo o Año)
            $habilitacionesFiltradas = $todasHabilitaciones->filter(function ($h) use ($idPer, $anio, $mes) {
                if (!empty($idPer) && (int) $h->idper !== (int) $idPer) {
                    return false;
                }
                if (!empty($anio) && (int) $h->anio !== (int) $anio) {
                    return false;
                }
                if (!empty($mes) && (int) $h->mes !== (int) $mes) {
                    return false;
                }
                return true;
            });

            $porcentajeAvanceFiltro = $habilitacionesFiltradas->isNotEmpty()
                ? round($habilitacionesFiltradas->avg('porcentaje_llenado'), 1)
                : 0;

            // Análisis específico del MES ACTUAL
            $habsMesActual = $todasHabilitaciones->filter(function ($h) use ($mesActual, $anioActual) {
                return (int) $h->mes === $mesActual && (int) $h->anio === $anioActual;
            });

            $estadoMesActual = [
                'tiene_habilitado'  => $habsMesActual->isNotEmpty(),
                'ha_llenado'        => false,
                'porcentaje_llenado'=> 0,
                'estado'            => 'SIN_HABILITAR_MES',
                'etiqueta'          => 'Sin habilitar este mes',
                'fecha_limite'      => null,
            ];

            if ($habsMesActual->isNotEmpty()) {
                $promedioMes = round($habsMesActual->avg('porcentaje_llenado'), 1);
                $primeraMes = $habsMesActual->first();
                $haLlenado = $promedioMes > 0;

                $estadoMesActual = [
                    'tiene_habilitado'   => true,
                    'ha_llenado'         => $haLlenado,
                    'porcentaje_llenado' => $promedioMes,
                    'estado'             => $primeraMes->estado,
                    'etiqueta'           => $haLlenado
                        ? "Llenado al {$promedioMes}%"
                        : ($primeraMes->estado === 'NO_LLENADO' ? 'No se ha llenado' : 'Habilitado (0% llenado)'),
                    'fecha_limite'       => $primeraMes->fecha_limite ? $primeraMes->fecha_limite->format('Y-m-d H:i') : null,
                ];
            }

            // Director del proyecto
            $directorObj = $proyecto->invi_detalle_integrante->first(function ($int) {
                $fn = trim($int->funciones->nombre_funcion ?? '');
                return Str::startsWith($fn, ['Director']);
            }) ?? $proyecto->invi_detalle_integrante->first();

            $directorNombre = 'No asignado';
            if ($directorObj && $directorObj->informacionPersonalD) {
                $d = $directorObj->informacionPersonalD;
                $directorNombre = trim(($d->NombInfPer ?? '') . ' ' . ($d->ApellInfPer ?? '') . ' ' . ($d->ApellMatInfPer ?? ''));
            }

            return [
                'proyect_id'               => $proyecto->proyect_id,
                'proyect_cod'              => $proyecto->proyect_cod,
                'proyect_nombre'           => $proyecto->proyect_nombre ?: $proyecto->proyect_titulo,
                'fechainicio'              => $proyecto->fechainicio,
                'fechafin'                 => $proyecto->fechafin,
                'convocatoria'             => $proyecto->invi_convocatoria,
                'director'                 => $directorNombre,
                'porcentaje_avance_filtro' => $porcentajeAvanceFiltro,
                'total_entregas_filtradas' => $habilitacionesFiltradas->count(),
                'estado_mes_actual'        => $estadoMesActual,
                'formatos'                 => $formatosDetalle,
            ];
        });

        return response()->json([
            'data' => $itemsTransformados,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
        ]);
    }

    /**
     * Habilita un informe/formato asignado para que el docente lo llene hasta una fecha límite.
     * Estado inicial: HABILITADO ("Habilitado para llenar").
     */
    public function habilitarInforme(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_proyecto_formato'       => 'required|integer|exists:invi_proyectos_formatos,id_proyecto_formato',
            'fecha_limite'              => 'required|date|after:now',
            'idper'                     => 'nullable|integer',
            'mes'                       => 'nullable|integer|min:1|max:12',
            'anio'                      => 'nullable|integer|min:2020|max:2100',
            'indicaciones_habilitacion' => 'nullable|string|max:1000',
        ], [
            'fecha_limite.after' => 'La fecha y hora límite debe ser posterior al momento actual.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $pf = Invi_proyectos_formatos::with('plantilla')->find($request->input('id_proyecto_formato'));

        // Verificar si ya existe una habilitación abierta para ese mismo periodo/mes/año
        $existente = Invi_habilitaciones_informes::where('id_proyecto_formato', $pf->id_proyecto_formato)
            ->where('idper', $request->input('idper'))
            ->where('mes', $request->input('mes'))
            ->where('anio', $request->input('anio'))
            ->whereIn('estado', ['HABILITADO', 'DEVUELTO_OBSERVACIONES', 'NO_LLENADO'])
            ->first();

        if ($existente) {
            $existente->update([
                'fecha_habilitacion'        => Carbon::now(),
                'fecha_limite'              => Carbon::parse($request->input('fecha_limite')),
                'estado'                    => 'HABILITADO',
                'indicaciones_habilitacion' => $request->input('indicaciones_habilitacion'),
            ]);
            $habilitacion = $existente;
        } else {
            $habilitacion = Invi_habilitaciones_informes::create([
                'id_proyecto_formato'       => $pf->id_proyecto_formato,
                'proyect_id'                => $pf->proyect_id,
                'id_plantilla'              => $pf->id_plantilla,
                'idper'                     => $request->input('idper'),
                'mes'                       => $request->input('mes'),
                'anio'                      => $request->input('anio'),
                'fecha_habilitacion'        => Carbon::now(),
                'fecha_limite'              => Carbon::parse($request->input('fecha_limite')),
                'porcentaje_llenado'        => 0,
                'estado'                    => 'HABILITADO',
                'indicaciones_habilitacion' => $request->input('indicaciones_habilitacion'),
            ]);
        }

        $pf->update(['estado_llenado' => 'HABILITADO']);

        return response()->json([
            'error'   => false,
            'mensaje' => "Formato ({$pf->plantilla->nombre_formato}) habilitado para llenar hasta " . Carbon::parse($request->input('fecha_limite'))->format('d/m/Y H:i'),
            'data'    => $habilitacion,
        ]);
    }

    /**
     * Bandeja de Revisión de Informes Entregados / Vencidos / Devueltos / Listos para Imprimir.
     */
    public function bandejaRevision(Request $request)
    {
        $this->sincronizarEstadosVencidos();

        $perPage = (int) $request->input('per_page', 12);
        $search = trim((string) $request->input('search_query', ''));
        $idConvocatoria = $request->input('id_convocatoria');
        $estado = $request->input('estado');
        $codigoFormato = $request->input('codigo_formato');
        $idPer = $request->input('idper');
        $mes = $request->input('mes');
        $anio = $request->input('anio');

        $query = Invi_habilitaciones_informes::with([
            'proyecto.invi_convocatoria',
            'plantilla',
            'periodoLectivo',
            'informe',
        ])->whereHas('proyecto.invi_convocatoria', function ($q) {
            $q->where('tipo_convocatoria', 'VINCULACIÓN');
        });

        if (!empty($idConvocatoria)) {
            $query->whereHas('proyecto', fn($q) => $q->where('id_convocatoria', $idConvocatoria));
        }

        if (!empty($estado)) {
            $query->where('estado', $estado);
        }

        if (!empty($codigoFormato)) {
            $query->whereHas('plantilla', fn($q) => $q->where('codigo_formato', $codigoFormato));
        }

        if (!empty($idPer)) {
            $query->where('idper', $idPer);
        }

        if (!empty($mes)) {
            $query->where('mes', $mes);
        }

        if (!empty($anio)) {
            $query->where('anio', $anio);
        }

        if ($search !== '') {
            $query->whereHas('proyecto', function ($q) use ($search) {
                $q->where('proyect_nombre', 'LIKE', "%{$search}%")
                    ->orWhere('proyect_cod', 'LIKE', "%{$search}%");
            });
        }

        $paginated = $query->orderByDesc('updated_at')->paginate($perPage);

        $items = collect($paginated->items())->map(function ($hab) {
            $hab->porcentaje_llenado = $this->calcularPorcentajeLlenado($hab);
            $hab->puede_eliminar = !$this->habilitacionTieneContenido($hab);
            return $hab;
        });

        return response()->json([
            'data' => $items,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
        ]);
    }

    /**
     * Visualizar todo el contenido llenado de un informe (Campos MANUALES + Tablas SISTEMA)
     * para que el revisor pueda auditarlo antes de aprobar o devolver con observaciones.
     */
    public function detalleInforme($idHabilitacion)
    {
       $this->sincronizarEstadosVencidos();

        $hab = Invi_habilitaciones_informes::with([
            'proyecto.invi_convocatoria',
            'proyecto.invi_detalle_integrante.informacionPersonalD',
            'proyecto.invi_detalle_integrante.funciones',
            'plantilla.invi_campos_plantilla' => fn($q) => $q->orderBy('orden'),
            'periodoLectivo',
            'informe',
        ])->find($idHabilitacion);

        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Registro de informe no encontrado.'], 404);
        }

        $hab->porcentaje_llenado = $this->calcularPorcentajeLlenado($hab);

        // 1. Respuestas manuales guardadas (priorizando las de esta habilitación específica)
        $respuestasManuales = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
            ->where(function ($q) use ($hab) {
                $q->where('id_habilitacion', $hab->id_habilitacion)
                    ->orWhereNull('id_habilitacion');
            })
            ->orderByRaw('id_habilitacion IS NULL DESC')
            ->get()
            ->keyBy('id_campo_plantilla');

        $camposEvaluados = ($hab->plantilla->invi_campos_plantilla ?? collect())->map(function ($campo) use ($respuestasManuales, $hab) {
            $valor = null;
            $col = $campo->columna_origen;

            if ($campo->tipo_origen === 'MANUAL') {
                $valor = $respuestasManuales->get($campo->id_campo_plantilla)->valor_texto ?? null;
            } elseif ($col && $col !== '*') {
                if ($campo->tabla_origen === 'invi_proyectos' && $hab->proyecto) {
                    $valor = $hab->proyecto->{$col} ?? null;
                } elseif ($campo->tabla_origen === 'invi_informes' && $hab->informe) {
                    $valor = $hab->informe->{$col} ?? null;
                } elseif ($campo->tabla_origen === 'invi_convocatoria' && $hab->proyecto?->invi_convocatoria) {
                    $valor = $hab->proyecto->invi_convocatoria->{$col} ?? null;
                } elseif ($campo->tabla_origen === 'periodolectivo' && $hab->periodoLectivo) {
                    $valor = $hab->periodoLectivo->{$col} ?? null;
                }
            }

            return [
                'id_campo_plantilla' => $campo->id_campo_plantilla,
                'etiqueta_campo'     => $campo->etiqueta_campo,
                'clave_campo'        => $campo->clave_campo,
                'tipo_origen'        => $campo->tipo_origen,
                'tabla_origen'       => $campo->tabla_origen,
                'columna_origen'     => $campo->columna_origen,
                'es_requerido'       => $campo->es_requerido,
                'valor'              => $valor,
            ];
        });

        // 2. Tablas operativas de seguimiento asociadas al informe
        $informeId = $hab->id_informes ?? ($hab->informe->id_informes ?? null);

        $evidencias = $informeId
            ? Invi_informe_evidencias::where('informe_id', $informeId)
                ->get()
                ->map(function ($ev) {
                    $ev->url_archivo = $ev->ruta_archivo
                        ? "/vin/vinculacion/evidencias/{$ev->id}/archivo"
                        : null;
                    $ev->nombre_archivo = $ev->ruta_archivo ? basename($ev->ruta_archivo) : 'Archivo';
                    return $ev;
                })
            : [];

        $datosOperativos = [
            'actividades_seguimiento' => $informeId
                ? Invi_informe_actividades_seguimiento::with(['invi_actividades', 'invi_subactividades'])
                    ->where('informe_id', $informeId)->get()
                : [],
            'actividades_docentes' => $informeId
                ? Invi_informe_actividades_docentes::with(['docentes', 'invi_actividades'])
                    ->where('informe_id', $informeId)->orderBy('numero_semana')->get()
                : [],
            'asistencia_estudiantes' => $informeId
                ? Invi_informe_asistencia_estudiantes::with(['estudiantes'])
                    ->where('informe_id', $informeId)->get()
                : [],
            'beneficiarios' => $informeId
                ? Invi_informe_beneficiarios::with(['provincia', 'canton', 'parroquia'])
                    ->where('informe_id', $informeId)->get()
                : [],
            'evaluaciones_rubrica' => $informeId
                ? Invi_informe_evaluaciones_rubrica::where('informe_id', $informeId)->get()
                : [],
            'evidencias' => $evidencias,
        ];

        return response()->json([
            'habilitacion'     => $hab,
            'campos'           => $camposEvaluados,
            'datos_operativos' => $datosOperativos,
        ]);
    }

    /**
     * Acción de Revisión del Coordinador/Analista:
     * - DEVOLVER: Devuelve con observaciones (y opcionalmente nueva fecha límite para corregir).
     * - APROBAR: Marca sin observaciones -> "LISTO_IMPRIMIR" (Proyecto listo para imprimir y firmar).
     */
    public function revisarInforme(Request $request, $idHabilitacion)
    {
        $validator = Validator::make($request->all(), [
            'accion'                 => 'required|in:DEVOLVER,APROBAR',
            'observaciones_revision' => 'required_if:accion,DEVOLVER|nullable|string|max:2000',
            'nueva_fecha_limite'     => 'nullable|date|after:now',
        ], [
            'observaciones_revision.required_if' => 'Debes detallar las observaciones para devolver el informe.',
            'nueva_fecha_limite.after'           => 'La nueva fecha límite debe ser posterior a la actual.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $hab = Invi_habilitaciones_informes::with(['proyectoFormato', 'informe'])->find($idHabilitacion);
        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Registro no encontrado.'], 404);
        }

        $user = auth('api')->user() ?? auth('docente')->user();
        $revisorId = $user ? ($user->ciinfper ?? $user->CIInfPer ?? 'SISTEMA') : 'SISTEMA';
        $accion = $request->input('accion');

        if ($accion === 'DEVOLVER') {
            $updateData = [
                'estado'                 => 'DEVUELTO_OBSERVACIONES',
                'observaciones_revision' => trim((string) $request->input('observaciones_revision')),
                'revisado_por'           => $revisorId,
                'fecha_revision'         => Carbon::now(),
            ];

            if ($request->filled('nueva_fecha_limite')) {
                $updateData['fecha_limite'] = Carbon::parse($request->input('nueva_fecha_limite'));
            }

            $hab->update($updateData);

            if ($hab->proyectoFormato) {
                $hab->proyectoFormato->update(['estado_llenado' => 'DEVUELTO_OBSERVACIONES']);
            }
            if ($hab->informe) {
                $hab->informe->update(['estado' => 'DEVUELTO_OBSERVACIONES']);
            }

            return response()->json([
                'error'   => false,
                'mensaje' => 'El informe ha sido devuelto con observaciones al equipo del proyecto.',
            ]);
        }

        // ACCIÓN: APROBAR -> LISTO PARA IMPRIMIR Y FIRMAR
        $hab->update([
            'estado'                 => 'LISTO_IMPRIMIR',
            'observaciones_revision' => $request->input('observaciones_revision') ?: 'Aprobado sin observaciones. Listo para imprimir y firmar.',
            'revisado_por'           => $revisorId,
            'fecha_revision'         => Carbon::now(),
        ]);

        if ($hab->proyectoFormato) {
            $hab->proyectoFormato->update(['estado_llenado' => 'LISTO_IMPRIMIR']);
        }
        if ($hab->informe) {
            $hab->informe->update(['estado' => 'LISTO_IMPRIMIR']);
        }

        return response()->json([
            'error'   => false,
            'mensaje' => 'Informe aprobado sin observaciones. Estado actualizado a: Proyecto listo para imprimir y firmar.',
        ]);
    }

    // =========================================================================
    // MÉTODOS INTERNOS: CIERRE AUTOMÁTICO Y CÁLCULO DE PORCENTAJE
    // =========================================================================

    private function sincronizarEstadosVencidos(): void
    {
        $ahora = Carbon::now();

        $vencidas = Invi_habilitaciones_informes::whereIn('estado', ['HABILITADO', 'DEVUELTO_OBSERVACIONES'])
            ->where('fecha_limite', '<', $ahora)
            ->get();

        foreach ($vencidas as $hab) {
            $porcentaje = $this->calcularPorcentajeLlenado($hab);
            $tieneContenido = $porcentaje > 0 || !empty($hab->id_informes);

            $nuevoEstado = $tieneContenido ? 'ENTREGADO_REVISION' : 'NO_LLENADO';

            $hab->update([
                'porcentaje_llenado' => $porcentaje,
                'estado'             => $nuevoEstado,
                'fecha_entrega'      => $tieneContenido ? ($hab->fecha_entrega ?? $hab->fecha_limite) : null,
            ]);

            if ($hab->proyectoFormato) {
                $hab->proyectoFormato->update(['estado_llenado' => $nuevoEstado]);
            }
            if ($hab->informe) {
                $hab->informe->update(['estado' => $nuevoEstado]);
            }
        }
    }

    private function calcularPorcentajeLlenado(Invi_habilitaciones_informes $hab): float
    {
        // Si ya tiene un informe con porcentaje calculado explícito y sin campos manuales pendientes
        $camposManuales = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
            ->where('tipo_origen', 'MANUAL')
            ->get();

        $totalCriterios = 0;
        $cumplidos = 0;

        if ($camposManuales->isNotEmpty()) {
            $totalCriterios += $camposManuales->count();
            $respondidos = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
                ->where(function ($q) use ($hab) {
                    $q->where('id_habilitacion', $hab->id_habilitacion)
                        ->orWhereNull('id_habilitacion');
                })
                ->whereIn('id_campo_plantilla', $camposManuales->pluck('id_campo_plantilla'))
                ->whereNotNull('valor_texto')
                ->where('valor_texto', '!=', '')
                ->distinct('id_campo_plantilla')
                ->count('id_campo_plantilla');

            $cumplidos += $respondidos;
        }

        // Verificar tablas operativas asociadas si la plantilla tiene campos SISTEMA de matrices
        $tablasMatriz = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
            ->where('tipo_origen', 'SISTEMA')
            ->whereNotIn('tabla_origen', ['invi_proyectos', 'invi_informes'])
            ->pluck('tabla_origen')
            ->unique();

        if ($tablasMatriz->isNotEmpty()) {
            $totalCriterios += $tablasMatriz->count();
            if ($hab->id_informes) {
                foreach ($tablasMatriz as $tabla) {
                    $tieneFilas = DB::table($tabla)->where('informe_id', $hab->id_informes)->exists();
                    if ($tieneFilas) {
                        $cumplidos++;
                    }
                }
            }
        }

        if ($totalCriterios === 0) {
            if ($hab->informe && $hab->informe->porcentaje_avance_global > 0) {
                return (float) $hab->informe->porcentaje_avance_global;
            }
            return (float) $hab->porcentaje_llenado;
        }

        return round(($cumplidos / $totalCriterios) * 100, 1);
    }
    /**
     * Elimina la asignación de un formato a un proyecto (invi_proyectos_formatos)
     * ÚNICAMENTE si no tiene ninguna habilitación o respuesta llenada.
     */
    public function eliminarAsignacionFormato($idProyectoFormato)
    {
        $this->sincronizarEstadosVencidos();

        $pf = Invi_proyectos_formatos::with(['plantilla', 'habilitaciones'])->find($idProyectoFormato);

        if (!$pf) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'La asignación del formato no existe o ya fue eliminada.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($this->asignacionFormatoTieneContenido($pf)) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'No se puede eliminar esta asignación porque el formato ya tiene información registrada o entregada.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $nombreFormato = $pf->plantilla->nombre_formato ?? 'Formato';

        DB::transaction(function () use ($pf) {
            $idsHabilitaciones = $pf->habilitaciones->pluck('id_habilitacion');

            if ($idsHabilitaciones->isNotEmpty()) {
                Invi_respuestas_manuales_formato::whereIn('id_habilitacion', $idsHabilitaciones)->delete();
                $pf->habilitaciones()->delete();
            }

            $pf->delete();
        });

        return response()->json([
            'error'   => false,
            'mensaje' => "Asignación del formato ({$nombreFormato}) eliminada correctamente.",
        ]);
    }

    /**
     * Elimina una habilitación puntual (invi_habilitaciones_informes) desde la bandeja
     * ÚNICAMENTE si no fue llenada (0% avance y sin informe asociado).
     */
    public function eliminarHabilitacion($idHabilitacion)
    {
        $this->sincronizarEstadosVencidos();

        $hab = Invi_habilitaciones_informes::with(['plantilla', 'proyectoFormato'])->find($idHabilitacion);

        if (!$hab) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'El registro de habilitación no existe o ya fue eliminado.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($this->habilitacionTieneContenido($hab)) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'No se puede eliminar este registro porque ya contiene información llenada.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($hab) {
            $pf = $hab->proyectoFormato;

            Invi_respuestas_manuales_formato::where('id_habilitacion', $hab->id_habilitacion)->delete();
            $hab->delete();

            if ($pf) {
                $ultimaRestante = Invi_habilitaciones_informes::where('id_proyecto_formato', $pf->id_proyecto_formato)
                    ->orderByDesc('id_habilitacion')
                    ->first();

                $pf->update([
                    'estado_llenado' => $ultimaRestante ? $ultimaRestante->estado : 'PENDIENTE',
                ]);
            }
        });

        return response()->json([
            'error'   => false,
            'mensaje' => 'Asignación/habilitación sin llenar eliminada correctamente.',
        ]);
    }

    // =========================================================================
    // HELPERS DE VERIFICACIÓN DE CONTENIDO LLENADO
    // =========================================================================

    private function habilitacionTieneContenido(Invi_habilitaciones_informes $hab): bool
    {
        if (in_array($hab->estado, ['ENTREGADO_REVISION', 'DEVUELTO_OBSERVACIONES', 'LISTO_IMPRIMIR'], true)) {
            return true;
        }

        if (!empty($hab->id_informes)) {
            return true;
        }

        if ($this->calcularPorcentajeLlenado($hab) > 0) {
            return true;
        }

        $camposIds = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
            ->pluck('id_campo_plantilla');

        if ($camposIds->isNotEmpty()) {
            $tieneRespuestas = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
                ->where(function ($q) use ($hab) {
                    $q->where('id_habilitacion', $hab->id_habilitacion)
                      ->orWhereNull('id_habilitacion');
                })
                ->whereIn('id_campo_plantilla', $camposIds)
                ->whereNotNull('valor_texto')
                ->where('valor_texto', '!=', '')
                ->exists();

            if ($tieneRespuestas) {
                return true;
            }
        }

        return false;
    }

    private function asignacionFormatoTieneContenido(Invi_proyectos_formatos $pf): bool
    {
        if (in_array($pf->estado_llenado, ['ENTREGADO_REVISION', 'DEVUELTO_OBSERVACIONES', 'LISTO_IMPRIMIR'], true)) {
            return true;
        }

        foreach ($pf->habilitaciones as $hab) {
            if ($this->habilitacionTieneContenido($hab)) {
                return true;
            }
        }

        $camposIds = Invi_campos_plantilla::where('id_plantilla', $pf->id_plantilla)
            ->pluck('id_campo_plantilla');

        if ($camposIds->isNotEmpty()) {
            $tieneRespuestas = Invi_respuestas_manuales_formato::where('proyect_id', $pf->proyect_id)
                ->whereIn('id_campo_plantilla', $camposIds)
                ->whereNotNull('valor_texto')
                ->where('valor_texto', '!=', '')
                ->exists();

            if ($tieneRespuestas) {
                return true;
            }
        }

        return false;
    }
    /**
     * Devuelve el archivo PDF firmado asociado a una habilitación/entrega
     * para visualizarlo en el navegador.
     */
    public function verPdfFirmado($idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::with(['plantilla', 'proyecto'])->find($idHabilitacion);

        if (!$hab) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Registro de informe no encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (empty($hab->ruta_pdf_firmado)) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Este informe aún no tiene un archivo PDF firmado registrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        $ruta = ltrim((string) $hab->ruta_pdf_firmado, '/');
        $rutaSinStorage = Str::startsWith($ruta, 'storage/') ? Str::after($ruta, 'storage/') : $ruta;
        $fullPath = null;

        if (Storage::disk('local')->exists($ruta)) {
            $fullPath = rtrim((string) config('filesystems.disks.local.root'), '/\\')
                . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ruta);
        } elseif (Storage::disk('public')->exists($rutaSinStorage)) {
            $fullPath = rtrim((string) config('filesystems.disks.public.root'), '/\\')
                . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rutaSinStorage);
        } elseif (file_exists(public_path($ruta))) {
            $fullPath = public_path($ruta);
        }

        if (!$fullPath || !file_exists($fullPath)) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'El archivo PDF firmado no se encuentra disponible en el servidor.',
            ], Response::HTTP_NOT_FOUND);
        }

        $codigo = $hab->plantilla->codigo_formato ?? 'INFORME';
        $proyCod = $hab->proyecto->proyect_cod ?? $hab->proyect_id;
        $nombreDescarga = Str::slug("{$codigo}_{$proyCod}_firmado", '_') . '.pdf';

        return response()->file($fullPath, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombreDescarga . '"',
        ]);
    }


}
