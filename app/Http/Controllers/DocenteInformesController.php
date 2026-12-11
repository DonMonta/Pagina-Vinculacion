<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Bitacora;
use App\Models\Invi_actividades;
use App\Models\Invi_campos_plantilla;
use App\Models\Invi_deta_inte;
use App\Models\Invi_habilitaciones_informes;
use App\Models\Invi_informe_actividades_docentes;
use App\Models\Invi_informe_actividades_seguimiento;
use App\Models\Invi_informe_asistencia_estudiantes;
use App\Models\Invi_informe_beneficiarios;
use App\Models\Invi_informe_evaluaciones_rubrica;
use App\Models\Invi_informe_evidencias;
use App\Models\Invi_informes;
use App\Models\Invi_proyectos;
use App\Models\Invi_respuestas_manuales_formato;
use App\Models\Canton;
use App\Models\Parroquia;
use App\Models\Provincia;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DocenteInformesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request) {}

    /**
     * Display the specified resource.
     */
    public function show(string $id) {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id) {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    public function verArchivoEvidencia($id)
    {
        $evidencia = Invi_informe_evidencias::findOrFail($id);

        $rutaRelativa = ltrim((string) $evidencia->ruta_archivo, '/');

        // Evitar traversal de directorios (../)
        if ($rutaRelativa === '' || str_contains($rutaRelativa, '..')) {
            abort(404, 'Archivo de evidencia no válido.');
        }

        // Buscar primero en almacenamiento privado (storage/app) y luego en public (storage/app/public)
        if (Storage::disk('local')->exists($rutaRelativa)) {
            $rutaAbsoluta = storage_path('app/' . $rutaRelativa);
        } elseif (Storage::disk('public')->exists($rutaRelativa)) {
            $rutaAbsoluta = storage_path('app/public/' . $rutaRelativa);
        } else {
            abort(404, 'Archivo de evidencia no encontrado.');
        }

        return response()->file($rutaAbsoluta, [
            'Content-Disposition' => 'inline; filename="' . basename($rutaAbsoluta) . '"',
        ]);
    }
    public function informesPorProyecto(Request $request, $proyectId)
    {
        $this->sincronizarVencidosProyecto((int) $proyectId);

        $permiso = $this->verificarPermisoDocente((int) $proyectId);
        if (!$permiso['pertenece']) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'No perteneces al equipo de este proyecto.',
            ], Response::HTTP_FORBIDDEN);
        }

        $habilitaciones = Invi_habilitaciones_informes::with([
            'plantilla',
            'periodoLectivo',
            'informe',
        ])
            ->where('proyect_id', $proyectId)
            ->orderByDesc('id_habilitacion')
            ->get()
            ->map(function ($hab) use ($permiso) {
                $ahora = Carbon::now();
                $fechaLimite = !empty($hab->fecha_limite) ? Carbon::parse($hab->fecha_limite) : null;
                $enPlazo = $fechaLimite ? $ahora->lte($fechaLimite) : false;

                $estadoEditable = in_array($hab->estado, ['HABILITADO', 'DEVUELTO_OBSERVACIONES']);
                $aprobadoParaPdf = in_array($hab->estado, ['LISTO_IMPRIMIR', 'FIRMADO']);

                return [
                    'id_habilitacion'           => $hab->id_habilitacion,
                    'id_proyecto_formato'       => $hab->id_proyecto_formato,
                    'proyect_id'                => $hab->proyect_id,
                    'id_plantilla'              => $hab->id_plantilla,
                    'codigo_formato'            => $hab->plantilla->codigo_formato ?? 'S/C',
                    'nombre_formato'            => $hab->plantilla->nombre_formato ?? 'Formato',
                    'version'                   => $hab->plantilla->version ?? '1.0',
                    'mes'                       => $hab->mes,
                    'anio'                      => $hab->anio,
                    'idper'                     => $hab->idper,
                    'periodo'                   => $hab->periodoLectivo,
                    'fecha_habilitacion'        => !empty($hab->fecha_habilitacion) ? Carbon::parse($hab->fecha_habilitacion)->format('Y-m-d H:i') : null,
                    'fecha_limite'              => $fechaLimite ? $fechaLimite->format('Y-m-d H:i') : null,
                    'porcentaje_llenado'        => (float) $hab->porcentaje_llenado,
                    'estado'                    => $hab->estado,
                    'indicaciones_habilitacion' => $hab->indicaciones_habilitacion,
                    'observaciones_revision'    => $hab->observaciones_revision,
                    'fecha_revision'            => !empty($hab->fecha_revision) ? Carbon::parse($hab->fecha_revision)->format('Y-m-d H:i') : null,
                    'tiene_pdf_generado'        => !empty($hab->ruta_pdf_generado),
                    'tiene_pdf_firmado'         => !empty($hab->ruta_pdf_firmado),
                    'fecha_subida_firmado'      => !empty($hab->fecha_subida_firmado) ? Carbon::parse($hab->fecha_subida_firmado)->format('Y-m-d H:i') : null,
                    'puede_llenar'              => $permiso['es_director'] && $estadoEditable && $enPlazo,
                    'puede_generar_pdf'         => $permiso['es_director'] && $aprobadoParaPdf,
                    'puede_subir_firmado'       => $permiso['es_director'] && $aprobadoParaPdf,
                ];
            });

        return response()->json([
            'es_director'    => $permiso['es_director'],
            'funcion'        => $permiso['funcion'],
            'habilitaciones' => $habilitaciones,
        ]);
    }

    public function cargarFormulario($idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::with([
            'proyecto.invi_convocatoria',
            'plantilla.invi_campos_plantilla' => fn($q) => $q->orderBy('orden'),
            'periodoLectivo',
            'informe',
        ])->find($idHabilitacion);

        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Informe no encontrado.'], 404);
        }

        $permiso = $this->verificarPermisoDocente((int) $hab->proyect_id);
        if (!$permiso['pertenece']) {
            return response()->json(['error' => true, 'mensaje' => 'Acceso denegado al proyecto.'], 403);
        }

        $respuestasGuardadas = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
            ->where('id_habilitacion', $hab->id_habilitacion)
            ->pluck('valor_texto', 'id_campo_plantilla');

        $programas = DB::table('invi_detalle_programa as dp')
            ->join('invi_programa as p', 'p.id_programa', '=', 'dp.id_programa')
            ->where('dp.proyect_id', $hab->proyect_id)
            ->pluck('p.nombre_programa')
            ->toArray();
        $nombrePrograma = !empty($programas) ? implode(' / ', $programas) : 'No asignado';

        $tablasRequeridas = [];
        $camposFormulario = ($hab->plantilla->invi_campos_plantilla ?? collect())->map(function ($campo) use ($respuestasGuardadas, $hab, $nombrePrograma, &$tablasRequeridas) {
            if ($campo->tipo_origen === 'SISTEMA' && !empty($campo->tabla_origen) && !in_array($campo->tabla_origen, ['invi_proyectos', 'invi_informes', 'invi_programa'])) {
                $tablasRequeridas[] = $campo->tabla_origen;
            }

            $valorSistema = null;
            if ($campo->tipo_origen === 'SISTEMA') {
                if ($campo->tabla_origen === 'invi_programa') {
                    $valorSistema = $nombrePrograma;
                } elseif ($campo->tabla_origen === 'invi_proyectos' && $campo->columna_origen) {
                    $col = $campo->columna_origen;
                    $valorSistema = $hab->proyecto->{$col} ?? '';
                } elseif ($campo->tabla_origen === 'invi_informes' && $campo->columna_origen) {
                    $col = $campo->columna_origen;
                    $valorSistema = $hab->informe->{$col} ?? ($col === 'parcial' ? "Mes {$hab->mes} - {$hab->anio}" : '');
                }
            }

            return [
                'id_campo_plantilla' => $campo->id_campo_plantilla,
                'etiqueta_campo'     => $campo->etiqueta_campo,
                'clave_campo'        => $campo->clave_campo,
                'tipo_origen'        => $campo->tipo_origen,
                'tabla_origen'       => $campo->tabla_origen,
                'columna_origen'     => $campo->columna_origen,
                'tipo_dato_input'    => $campo->tipo_dato_input,
                'es_requerido'       => (bool) $campo->es_requerido,
                'valor_sistema'      => $valorSistema,
                'valor_respuesta'    => $respuestasGuardadas->get($campo->id_campo_plantilla, ''),
            ];
        });

        $catalogosProyecto = $this->obtenerCatalogosProyecto((int) $hab->proyect_id, $nombrePrograma);

        $informeId = $hab->id_informes;
        $docentesGuardados = collect();
        if ($informeId && Schema::hasTable('invi_informe_actividades_docentes')) {
            $docentesGuardados = DB::table('invi_informe_actividades_docentes')
                ->where('informe_id', $informeId)
                ->orderBy('CIInfPer')
                ->orderBy('numero_semana')
                ->orderBy('id_infor_act_doc')
                ->get();
        }

        $matrices = [
            'actividades_seguimiento' => $informeId
                ? Invi_informe_actividades_seguimiento::where('informe_id', $informeId)->get()
                : [],
            'actividades_docentes' => $docentesGuardados,
            'asistencia_estudiantes' => $informeId
                ? DB::table('invi_informe_asistencia_estudiantes as ae')
                ->leftJoin('informacionpersonal as ip', 'ip.CIInfPer', '=', 'ae.CIInfPer')
                ->where('ae.informe_id', $informeId)
                ->select(
                    'ae.*',
                    'ip.NombInfPer',
                    'ip.ApellInfPer',
                    'ip.ApellMatInfPer'
                )
                ->get()
                : [],
            'beneficiarios' => $informeId
                ? Invi_informe_beneficiarios::where('informe_id', $informeId)->get()
                : [],
            'evaluaciones_rubrica' => $informeId
                ? Invi_informe_evaluaciones_rubrica::where('informe_id', $informeId)->get()
                : [],
            'evidencias' => $informeId
                ? Invi_informe_evidencias::where('informe_id', $informeId)->get()
                : [],
        ];

        $enPlazo = $hab->fecha_limite ? Carbon::now()->lte($hab->fecha_limite) : false;
        $soloLectura = !$permiso['es_director'] || !in_array($hab->estado, ['HABILITADO', 'DEVUELTO_OBSERVACIONES']) || !$enPlazo;

        return response()->json([
            'habilitacion'       => $hab,
            'solo_lectura'       => $soloLectura,
            'tablas_requeridas'  => array_values(array_unique($tablasRequeridas)),
            'campos'             => $camposFormulario,
            'matrices'           => $matrices,
            'catalogos_proyecto' => $catalogosProyecto,
        ]);
    }

    public function crearSubactividad(Request $request, $idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::find($idHabilitacion);
        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Habilitación no encontrada.'], 404);
        }

        $permiso = $this->verificarPermisoDocente((int) $hab->proyect_id);
        if (!$permiso['es_director']) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Solo el Director(a) del proyecto puede agregar subactividades.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validator = Validator::make($request->all(), [
            'id_actividades' => 'required|integer|exists:invi_actividades,id_actividades',
            'nom_sub_actv'   => 'required|string|max:255',
            'fecha_desde'    => 'required|date',
            'fecha_hasta'    => 'required|date|after_or_equal:fecha_desde',
            'horas'          => 'required|integer|min:1',
        ], [
            'id_actividades.required'    => 'Debes seleccionar primero la actividad principal.',
            'nom_sub_actv.required'      => 'El nombre de la subactividad es obligatorio.',
            'fecha_desde.required'       => 'La fecha de inicio de la subactividad es obligatoria.',
            'fecha_hasta.required'       => 'La fecha de fin de la subactividad es obligatoria.',
            'fecha_hasta.after_or_equal' => 'La fecha hasta no puede ser menor que la fecha desde.',
            'horas.required'             => 'Las horas de la subactividad son obligatorias.',
            'horas.min'                  => 'La subactividad debe tener al menos 1 hora.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => $validator->errors()->first(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $actividad = DB::table('invi_actividades')
            ->where('id_actividades', $request->id_actividades)
            ->where('proyect_id', $hab->proyect_id)
            ->first();

        if (!$actividad) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'La actividad seleccionada no pertenece a este proyecto.',
            ], Response::HTTP_FORBIDDEN);
        }

        $subDesde = Carbon::parse($request->fecha_desde)->startOfDay();
        $subHasta = Carbon::parse($request->fecha_hasta)->startOfDay();

        if (!empty($actividad->fecha_desde)) {
            $actDesde = Carbon::parse($actividad->fecha_desde)->startOfDay();
            if ($subDesde->lt($actDesde)) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => "La fecha de inicio ({$subDesde->format('d/m/Y')}) no puede ser anterior al inicio de la actividad ({$actDesde->format('d/m/Y')}).",
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        if (!empty($actividad->fecha_hasta)) {
            $actHasta = Carbon::parse($actividad->fecha_hasta)->startOfDay();
            if ($subHasta->gt($actHasta)) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => "La fecha de fin ({$subHasta->format('d/m/Y')}) no puede superar el fin de la actividad ({$actHasta->format('d/m/Y')}).",
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $horasActividad = (int) ($actividad->horas ?? 0);
        $horasYaAsignadas = (int) DB::table('invi_subactividad')
            ->where('id_actividades', $actividad->id_actividades)
            ->sum('horas');
        $horasNuevas = (int) $request->horas;

        if ($horasActividad > 0 && ($horasYaAsignadas + $horasNuevas) > $horasActividad) {
            $disponibles = max(0, $horasActividad - $horasYaAsignadas);
            return response()->json([
                'error'   => true,
                'mensaje' => "Las horas de las subactividades ({$horasYaAsignadas}h asignadas + {$horasNuevas}h nuevas) superan las {$horasActividad}h planificadas de la actividad. Horas disponibles: {$disponibles}h.",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $idSub = DB::table('invi_subactividad')->insertGetId([
            'id_actividades' => (int) $actividad->id_actividades,
            'nom_sub_actv'   => trim((string) $request->nom_sub_actv),
            'fecha_desde'    => $subDesde->toDateString(),
            'fecha_hasta'    => $subHasta->toDateString(),
            'horas'          => $horasNuevas,
        ]);

        $nuevaSub = DB::table('invi_subactividad')->where('id_subactividad', $idSub)->first();

        return response()->json([
            'error'             => false,
            'mensaje'           => 'Subactividad registrada y asociada correctamente.',
            'data'              => $nuevaSub,
            'horas_disponibles' => max(0, $horasActividad - ($horasYaAsignadas + $horasNuevas)),
        ], Response::HTTP_CREATED);
    }

    public function buscarEstudiantes(Request $request)
    {
        $termino = trim((string) $request->query('q', ''));

        $query = DB::table('informacionpersonal')
            ->join('factura', 'factura.cedula', '=', 'informacionpersonal.CIInfPer')
            ->join('detalle_matricula', 'factura.id', '=', 'detalle_matricula.idfactura')
            ->join('carrera', 'carrera.idCarr', '=', 'detalle_matricula.idcarr')
            ->join('facultad', 'facultad.idfacultad', '=', 'carrera.idfacultad')
            ->where('factura.idper', function ($sub) {
                $sub->select('idper')
                    ->from('periodolectivo')
                    ->where('StatusPerLec', 1)
                    ->limit(1);
            })
            ->where('carrera.StatusCarr', 1)
            ->whereIn('factura.tipo_documento', ['MATRICULA', 'MATRÍCULA'])
            ->where('carrera.optativa', 0)
            ->where('detalle_matricula.nivel', '!=', '0')
            ->whereNotNull('carrera.codihicenter');

        if ($termino !== '') {
            $query->where(function ($w) use ($termino) {
                $w->where('informacionpersonal.CIInfPer', 'LIKE', "%{$termino}%")
                    ->orWhere('informacionpersonal.NombInfPer', 'LIKE', "%{$termino}%")
                    ->orWhere('informacionpersonal.ApellInfPer', 'LIKE', "%{$termino}%")
                    ->orWhere('informacionpersonal.ApellMatInfPer', 'LIKE', "%{$termino}%");
            });
        }

        $estudiantes = $query->selectRaw("
                DISTINCT
                informacionpersonal.CIInfPer,
                informacionpersonal.NombInfPer,
                informacionpersonal.ApellInfPer,
                informacionpersonal.ApellMatInfPer,
                informacionpersonal.mailInst,
                informacionpersonal.GeneroPer,
                carrera.NombCarr,
                carrera.idCarr,
                carrera.codihicenter,
                facultad.siglas,
                detalle_matricula.nivel
            ")
            ->orderBy('informacionpersonal.ApellInfPer')
            ->limit(25)
            ->get();

        return response()->json([
            'data' => $estudiantes,
        ]);
    }

    public function guardarLlenado(Request $request, $idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::with(['plantilla', 'proyectoFormato'])->find($idHabilitacion);
        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Habilitación no encontrada.'], 404);
        }

        $permiso = $this->verificarPermisoDocente((int) $hab->proyect_id);
        if (!$permiso['es_director']) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Solo el Director(a) del proyecto puede llenar o modificar informes.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (!in_array($hab->estado, ['HABILITADO', 'DEVUELTO_OBSERVACIONES'])) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Este informe ya no se encuentra abierto para edición.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($hab->fecha_limite && Carbon::now()->gt($hab->fecha_limite)) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'El plazo de entrega para este informe ya venció.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $accion = $request->input('accion', 'BORRADOR');

        if ($accion === 'ENTREGAR') {
            $respuestas = $request->input('respuestas_manuales', []);
            $camposObligatorios = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
                ->where('tipo_origen', 'MANUAL')
                ->where('es_requerido', 1)
                ->get();

            foreach ($camposObligatorios as $campo) {
                $val = trim((string) ($respuestas[$campo->id_campo_plantilla] ?? ''));
                if ($val === '') {
                    return response()->json([
                        'error'   => true,
                        'mensaje' => "El campo obligatorio \"{$campo->etiqueta_campo}\" debe ser completado antes de entregar.",
                    ], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }

        try {
            $resultado = DB::transaction(function () use ($request, $hab, $accion, $permiso) {
                $informe = $hab->id_informes
                    ? Invi_informes::find($hab->id_informes)
                    : null;

                if (!$informe) {
                    $informe = new Invi_informes();
                }

                $informe->fill([
                    'proyecto_id'         => (int) $hab->proyect_id,
                    'id_proyecto_formato' => (int) $hab->id_proyecto_formato,
                    'id_habilitacion'     => (int) $hab->id_habilitacion,
                    'tipo_informe'        => $hab->plantilla->codigo_formato ?? 'INFORME',
                    'idper'               => !empty($hab->idper) ? (int) $hab->idper : null,
                    'parcial'             => $hab->mes ? "Mes {$hab->mes} - {$hab->anio}" : ($hab->anio ? "Año {$hab->anio}" : 'General'),
                    'estado'              => $accion === 'ENTREGAR' ? 'ENTREGADO_REVISION' : $hab->estado,
                    'CIInfPer'            => $permiso['ci'],
                    'fecha_presentacion'  => $accion === 'ENTREGAR' ? Carbon::now()->toDateString() : $informe->fecha_presentacion,
                ]);
                $informe->save();

                if (!$hab->id_informes) {
                    $hab->id_informes = $informe->id_informes;
                }

                // Guardar respuestas manuales
                $respuestas = $request->input('respuestas_manuales', []);
                foreach ($respuestas as $idCampo => $valorTexto) {
                    Invi_respuestas_manuales_formato::updateOrCreate(
                        [
                            'proyect_id'         => (int) $hab->proyect_id,
                            'id_habilitacion'    => (int) $hab->id_habilitacion,
                            'id_campo_plantilla' => (int) $idCampo,
                        ],
                        [
                            'valor_texto' => is_array($valorTexto)
                                ? json_encode($valorTexto, JSON_UNESCAPED_UNICODE)
                                : $valorTexto,
                        ]
                    );
                }

                // Guardar matrices operativas
                $this->sincronizarMatrices((int) $hab->proyect_id, (int) $informe->id_informes, $request);

                // Recalcular porcentaje
                $porcentaje = $this->calcularPorcentaje($hab, (int) $informe->id_informes);
                $informe->update(['porcentaje_avance_global' => $porcentaje]);

                $nuevoEstado = $accion === 'ENTREGAR' ? 'ENTREGADO_REVISION' : $hab->estado;

                $hab->update([
                    'id_informes'        => $informe->id_informes,
                    'porcentaje_llenado' => $porcentaje,
                    'estado'             => $nuevoEstado,
                    'fecha_entrega'      => $accion === 'ENTREGAR' ? Carbon::now() : $hab->fecha_entrega,
                ]);

                if ($hab->proyectoFormato) {
                    $hab->proyectoFormato->update(['estado_llenado' => $nuevoEstado]);
                }

                return [
                    'porcentaje' => $porcentaje,
                    'estado'     => $nuevoEstado,
                ];
            });

            $mensaje = $accion === 'ENTREGAR'
                ? 'Informe entregado exitosamente para revisión.'
                : "Borrador guardado correctamente (Avance actual: {$resultado['porcentaje']}%).";

            return response()->json([
                'error'   => false,
                'mensaje' => $mensaje,
                'data'    => $resultado,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Error al guardar la información del informe: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function generarPdfOficial($idHabilitacion)
    {
        try {
            $hab = Invi_habilitaciones_informes::with([
                'proyecto.invi_convocatoria',
                'proyecto.invi_detalle_fac_proy.facultades',
                'proyecto.invi_detalle_fac_proy.facultades_priori',
                'proyecto.invi_detalle_integrante.informacionPersonalD.titulos.nivel',
                'proyecto.invi_detalle_integrante.funciones',
                'plantilla.invi_campos_plantilla' => fn($q) => $q->orderBy('orden'),
                'periodoLectivo',
                'informe',
                'proyectoFormato',
            ])->find($idHabilitacion);

            if (!$hab) {
                return response()->json(['error' => true, 'mensaje' => 'Informe no encontrado.'], 404);
            }

            $permiso = $this->verificarPermisoDocente((int) $hab->proyect_id);
            if (!$permiso['es_director']) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => 'Solo el Director(a) puede generar el PDF oficial.',
                ], 403);
            }

            if (!in_array($hab->estado, ['LISTO_IMPRIMIR', 'FIRMADO'])) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => 'El PDF solo se genera cuando el informe ha sido revisado sin observaciones y aprobado (Listo para imprimir y firmar).',
                ], Response::HTTP_FORBIDDEN);
            }

            // 1. Programa(s)
            $nombrePrograma = 'No asignado';
            if (Schema::hasTable('invi_detalle_programa') && Schema::hasTable('invi_programa')) {
                $programas = DB::table('invi_detalle_programa as dp')
                    ->join('invi_programa as p', 'p.id_programa', '=', 'dp.id_programa')
                    ->where('dp.proyect_id', $hab->proyect_id)
                    ->pluck('p.nombre_programa')
                    ->filter()
                    ->toArray();

                if (!empty($programas)) {
                    $nombrePrograma = implode(' / ', $programas);
                }
            }

            // 2. Autoridades e Integrantes con Títulos Académicos (3er y 4to Nivel)
            $integrantes = ($hab->proyecto?->invi_detalle_integrante ?? collect())
                ->sortBy(function ($integrante) {
                    $nombreFuncion = strtoupper($integrante->funciones?->nombre_funcion ?? '');
                    return match (true) {
                        str_contains($nombreFuncion, 'DIRECTOR') && !str_contains($nombreFuncion, 'SUB') => 10,
                        str_contains($nombreFuncion, 'SUBDIRECTOR') => 20,
                        str_contains($nombreFuncion, 'DOCENTE') => 30,
                        str_contains($nombreFuncion, 'ESTUDIANTE') => 100,
                        empty($nombreFuncion) => 999,
                        default => 50,
                    };
                })->values();

            $formatearIntegrante = function ($reg) {
                if (!$reg) {
                    return null;
                }
                if ($reg->informacionPersonalD) {
                    return $this->formatearPersonaConTitulo($reg->informacionPersonalD, $reg->ciinfper_doc);
                }
                return $reg->ciinfper_doc;
            };

            $directorReg = $integrantes->first(fn($i) => (int) $i->id_funcion === 1 && (int) $i->estado === 1)
                ?? $integrantes->first(fn($i) => (int) $i->es_coordinador === 1 && (int) $i->estado === 1);
            $subdirectorReg = $integrantes->first(fn($i) => (int) $i->id_funcion === 2 && (int) $i->estado === 1);
            $tutorReg = $integrantes->first(fn($i) => (int) $i->id_funcion === 3 && (int) $i->estado === 1)
                ?? $directorReg;

            $directorNombre = $formatearIntegrante($directorReg) ?? 'No asignado';
            $subdirectorNombre = $formatearIntegrante($subdirectorReg) ?? '';
            $docenteTutorNombre = $formatearIntegrante($tutorReg) ?? $directorNombre;

            // 3. Facultad, Carrera y Responsable de Vinculación de Facultad (invi_responsable)
            $detallesFac = $hab->proyecto?->invi_detalle_fac_proy ?? collect();
            $facultadModel = $detallesFac->whereNotNull('id_facultad_priori')->first()?->facultades_priori
                ?? $detallesFac->whereNotNull('idfacultad')->first()?->facultades;

            $idCarr = $integrantes->pluck('idCarr')->filter()->first();
            $carreraNombre = 'No especificada';
            $idFacultadDesdeCarrera = null;

            if ($idCarr && Schema::hasTable('carrera')) {
                $colsCarr = Schema::getColumnListing('carrera');
                $colIdCarr = collect(['idCarr', 'id_carrera', 'id'])->first(fn($c) => in_array($c, $colsCarr));
                $colNomCarr = collect(['NombCarr', 'nombre_carrera', 'detalle', 'carrera'])->first(fn($c) => in_array($c, $colsCarr));
                if ($colIdCarr) {
                    $rowCarr = DB::table('carrera')->where($colIdCarr, $idCarr)->first();
                    if ($rowCarr) {
                        if ($colNomCarr && !empty($rowCarr->{$colNomCarr})) {
                            $carreraNombre = $rowCarr->{$colNomCarr};
                        }
                        if (isset($rowCarr->idfacultad)) {
                            $idFacultadDesdeCarrera = (int) $rowCarr->idfacultad;
                        }
                    }
                }
            }

            if (!$facultadModel && $idFacultadDesdeCarrera) {
                $facultadModel = \App\Models\Facultad::find($idFacultadDesdeCarrera);
            }

            $areaDocente = $integrantes
                ->pluck('informacionPersonalD.area')
                ->filter(fn($a) => !empty($a) && $a !== 'UTLVTE')
                ->first();

            if (!$facultadModel && $areaDocente) {
                $facultadModel = \App\Models\Facultad::where('siglas', $areaDocente)
                    ->orWhere('facultad', 'like', "%{$areaDocente}%")
                    ->first();
            }

            $facultadNombre = $facultadModel->facultad ?? ($areaDocente ?? 'FACI');
            $decanoNombre = $facultadModel->decano ?? '';
            $idFacultad = $facultadModel->idfacultad ?? $idFacultadDesdeCarrera;

            $responsableVinculacionNombre = '';
            if (Schema::hasTable('invi_responsable')) {
                $queryResp = \App\Models\Invi_responsable::with(['informacionpersonald.titulos.nivel']);

                if ($idFacultad) {
                    $queryResp->where('idfacultad', $idFacultad);
                }

                $responsablesFac = $queryResp->get()->filter(function ($r) {
                    $est = strtoupper(trim((string) $r->estado_responsable));
                    return in_array($est, ['1', 'ACTIVO', 'A', 'TRUE'], true);
                });

                // Priorizar si tipo_responsable indica facultad/vinculación, sino tomar el activo de la facultad
                $respElegido = $responsablesFac->first(function ($r) {
                    $tipo = strtoupper((string) $r->tipo_responsable);
                    return str_contains($tipo, 'FACULTAD') || str_contains($tipo, 'VINCUL');
                }) ?? $responsablesFac->first();

                if ($respElegido) {
                    $responsableVinculacionNombre = $respElegido->informacionpersonald
                        ? $this->formatearPersonaConTitulo($respElegido->informacionpersonald, $respElegido->ciinfper_doc)
                        : (string) $respElegido->ciinfper_doc;
                }
            }

            $listaIntegrantes = $integrantes
                ->filter(fn($i) => (int) $i->estado === 1)
                ->map(function ($i) use ($formatearIntegrante) {
                    return [
                        'cedula'      => $i->ciinfper_doc,
                        'nombre'      => $formatearIntegrante($i),
                        'funcion'     => $i->funciones->nombre_funcion ?? ($i->es_coordinador ? 'Director(a)' : 'Integrante'),
                        'id_funcion'  => (int) $i->id_funcion,
                        'institucion' => $i->informacionPersonalD->area ?? 'UTLVTE',
                        'correo'      => $i->informacionPersonalD->mailPer ?? ($i->informacionPersonalD->CorreoInfPer ?? ''),
                    ];
                })->values();

            // 4. Mes, respuestas manuales y variables del sistema
            $mesesEs = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
            ];
            $mesNombre = $hab->mes
                ? ($mesesEs[(int) $hab->mes] ?? "Mes {$hab->mes}")
                : ($hab->informe->parcial ?? '');

            $respuestas = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
                ->where(function ($q) use ($hab) {
                    $q->where('id_habilitacion', $hab->id_habilitacion)
                        ->orWhereNull('id_habilitacion');
                })
                ->orderByRaw('id_habilitacion IS NULL DESC')
                ->pluck('valor_texto', 'id_campo_plantilla');

            $variables = [];
            $camposOrdenados = [];

            foreach ($hab->plantilla->invi_campos_plantilla ?? [] as $campo) {
                $valor = '';
                $col = $campo->columna_origen;

                if ($campo->tipo_origen === 'MANUAL') {
                    $valor = $respuestas->get($campo->id_campo_plantilla, '');
                } elseif ($campo->tabla_origen === 'invi_programa') {
                    $valor = $nombrePrograma;
                } elseif ($campo->tabla_origen === 'invi_proyectos' && $hab->proyecto && $col && $col !== '*') {
                    $valor = $hab->proyecto->{$col} ?? '';
                } elseif ($campo->tabla_origen === 'invi_informes' && $hab->informe && $col && $col !== '*') {
                    $valor = $hab->informe->{$col} ?? '';
                }

                $variables[$campo->clave_campo] = $valor;
                $camposOrdenados[] = [
                    'etiqueta'        => $campo->etiqueta_campo,
                    'clave'           => $campo->clave_campo,
                    'origen'          => $campo->tipo_origen,
                    'tabla'           => $campo->tabla_origen,
                    'columna'         => $campo->columna_origen,
                    'tipo_dato_input' => $campo->tipo_dato_input ?? 'text',
                    'es_requerido'    => (bool) $campo->es_requerido,
                    'valor'           => $valor,
                ];
            }

            $informeId = $hab->id_informes ?? ($hab->informe->id_informes ?? null);

            // 5. Actividades y subactividades ordenadas por Objetivo -> Actividad -> Subactividad
            $seguimientoRaw = $informeId
                ? Invi_informe_actividades_seguimiento::with(['invi_actividades', 'invi_subactividades'])
                    ->where('informe_id', $informeId)
                    ->get()
                : collect();

            $objetivosMap = collect();
            if (Schema::hasTable('invi_obj_proy')) {
                $colsObj = Schema::getColumnListing('invi_obj_proy');
                $colDescObj = collect(['detalle_obj_proy', 'descripcion_obj_proy', 'nombre_objetivo', 'objetivo'])
                    ->first(fn($c) => in_array($c, $colsObj));
                if ($colDescObj) {
                    $objetivosMap = DB::table('invi_obj_proy')
                        ->where('proyect_id', $hab->proyect_id)
                        ->pluck($colDescObj, 'id_obj_proy');
                }
            }

            $actividadesSeguimiento = $seguimientoRaw->sortBy([
                fn($a, $b) => (int) ($a->invi_actividades->id_obj_proy ?? 0) <=> (int) ($b->invi_actividades->id_obj_proy ?? 0),
                fn($a, $b) => (int) $a->id_actividades <=> (int) $b->id_actividades,
                fn($a, $b) => (empty($a->id_subactividad) ? 0 : 1) <=> (empty($b->id_subactividad) ? 0 : 1),
                fn($a, $b) => (int) ($a->id_subactividad ?? 0) <=> (int) ($b->id_subactividad ?? 0),
            ])->values()->map(function ($seg) use ($objetivosMap) {
                $act = $seg->invi_actividades;
                $sub = $seg->invi_subactividades;
                $esSub = !empty($seg->id_subactividad);
                $idObj = $act->id_obj_proy ?? null;

                $planUtlvte = $esSub ? ($sub->presupuesto_utlvte ?? null) : ($act->presupuesto_utlvte ?? null);
                $planBenef  = $esSub ? ($sub->presupuesto_beneficiario ?? null) : ($act->presupuesto_beneficiario ?? null);

                $actPlanUtlvte = $act->presupuesto_utlvte ?? null;
                $actPlanBenef  = $act->presupuesto_beneficiario ?? null;

                return [
                    'id_actividades'              => (int) $seg->id_actividades,
                    'id_subactividad'             => $seg->id_subactividad ? (int) $seg->id_subactividad : null,
                    'es_subactividad'             => $esSub,
                    'id_obj_proy'                 => $idObj,
                    'objetivo_detalle'            => $idObj ? ($objetivosMap->get($idObj) ?? null) : null,
                    'actividad_nombre'            => $act->nom_actividad ?? "Actividad #{$seg->id_actividades}",
                    'actividad_fecha_desde_plan'  => $act->fecha_desde ?? null,
                    'actividad_fecha_hasta_plan'  => $act->fecha_hasta ?? null,
                    'actividad_horas_plan'        => (float) ($act->horas ?? 0),
                    'actividad_pres_plan_utlvte'  => $actPlanUtlvte !== null ? (float) $actPlanUtlvte : null,
                    'actividad_pres_plan_benef'   => $actPlanBenef !== null ? (float) $actPlanBenef : null,
                    'actividad_pres_plan_total'   => ($actPlanUtlvte !== null || $actPlanBenef !== null)
                        ? ((float) $actPlanUtlvte + (float) $actPlanBenef)
                        : null,
                    'nombre'                      => $esSub
                        ? ($sub->nom_sub_actv ?? "Subactividad #{$seg->id_subactividad}")
                        : ($act->nom_actividad ?? "Actividad #{$seg->id_actividades}"),
                    'fecha_desde_plan'            => $esSub ? ($sub->fecha_desde ?? null) : ($act->fecha_desde ?? null),
                    'fecha_hasta_plan'            => $esSub ? ($sub->fecha_hasta ?? null) : ($act->fecha_hasta ?? null),
                    'horas_plan'                  => (float) ($esSub ? ($sub->horas ?? 0) : ($act->horas ?? 0)),
                    'pres_plan_utlvte'            => $planUtlvte !== null ? (float) $planUtlvte : null,
                    'pres_plan_benef'             => $planBenef !== null ? (float) $planBenef : null,
                    'pres_plan_total'             => ($planUtlvte !== null || $planBenef !== null)
                        ? ((float) $planUtlvte + (float) $planBenef)
                        : null,
                    'fecha_inicio_real'           => $seg->fecha_inicio_real,
                    'fecha_fin_real'              => $seg->fecha_fin_real,
                    'horas_ejecutadas'            => (float) $seg->horas_ejecutadas,
                    'pres_real_utlvte'            => (float) $seg->presupuesto_real_utlvte,
                    'pres_real_benef'             => (float) $seg->presupuesto_real_beneficiario,
                    'pres_real_total'             => (float) $seg->presupuesto_real_total,
                    'estado_cumplimiento'         => $seg->estado_cumplimiento,
                    'porcentaje_avance'           => (float) ($seg->porcentaje_avance ?? 0),
                    'observaciones'               => $seg->observaciones ?? '',
                ];
            });

            // 6. Docentes participantes con títulos académicos y detalle semanal
            $detalleActividadesDocentes = collect();
            $docentesUnicos = collect();

            if ($informeId && Schema::hasTable('invi_informe_actividades_docentes')) {
                $rawDoc = Invi_informe_actividades_docentes::with(['docentes.titulos.nivel', 'invi_actividades'])
                    ->where('informe_id', $informeId)
                    ->orderBy('CIInfPer')
                    ->orderBy('numero_semana')
                    ->get();

                $detalleActividadesDocentes = $rawDoc->map(function ($d) {
                    $nombre = $d->docentes
                        ? $this->formatearPersonaConTitulo($d->docentes, $d->CIInfPer)
                        : $d->CIInfPer;
                    return [
                        'cedula'                => $d->CIInfPer,
                        'nombre'                => $nombre,
                        'numero_semana'         => (int) $d->numero_semana,
                        'fecha_inicio'          => $d->fecha_inicio,
                        'fecha_fin'             => $d->fecha_fin,
                        'horas'                 => (float) ($d->horas_dedicadas ?? ($d->horas ?? 0)),
                        'actividades_cumplidas' => $d->actividades_realizadas ?? ($d->invi_actividades->nom_actividad ?? ''),
                        'observaciones'         => $d->observaciones ?? '',
                    ];
                });

                $docentesUnicos = $detalleActividadesDocentes->unique('cedula')->values()->map(fn($d) => [
                    'cedula' => $d['cedula'],
                    'nombre' => $d['nombre'],
                ]);
            }

            if ($docentesUnicos->isEmpty()) {
                $docentesUnicos = $integrantes
                    ->filter(fn($i) => !empty($i->ciinfper_doc) && (int) $i->estado === 1)
                    ->map(function ($i) use ($formatearIntegrante) {
                        return [
                            'cedula' => $i->ciinfper_doc,
                            'nombre' => $formatearIntegrante($i),
                        ];
                    })->values();
            }

            // 7. Estudiantes participantes
            $asistenciaEstudiantes = $informeId
                ? Invi_informe_asistencia_estudiantes::with(['estudiantes'])
                    ->where('informe_id', $informeId)
                    ->get()
                    ->map(function ($est) {
                        $p = $est->estudiantes;
                        $nombre = $p ? trim("{$p->ApellInfPer} {$p->ApellMatInfPer} {$p->NombInfPer}") : $est->CIInfPer;
                        return [
                            'cedula'          => $est->CIInfPer,
                            'nombre'          => $nombre,
                            'horas_asignadas' => (float) ($est->horas_asignadas ?? 0),
                            'horas_cumplidas' => (float) ($est->horas_cumplidas ?? 0),
                            'asistio'         => (bool) ($est->asistio ?? true),
                            'estado'          => $est->estado ?? 'EN_PROCESO',
                            'observaciones'   => $est->observaciones ?? '',
                        ];
                    })
                : collect();

            // 8. Beneficiarios
            $beneficiarios = $informeId
                ? Invi_informe_beneficiarios::with(['provincia', 'canton', 'parroquia'])
                    ->where('informe_id', $informeId)
                    ->get()
                    ->map(function ($ben) {
                        return [
                            'tipo_beneficiario'       => $ben->tipo_beneficiario ?? 'DIRECTO',
                            'cedula'                  => $ben->cedula_identidad ?? '',
                            'nombres_apellidos'       => $ben->nombres_apellidos ?: ($ben->grupo_comunidad_entidad ?? ''),
                            'sexo'                    => $ben->sexo ?? '',
                            'edad'                    => $ben->edad ?? '',
                            'tiene_discapacidad'      => (bool) $ben->tiene_discapacidad,
                            'tipo_grado_discapacidad' => $ben->tipo_grado_discapacidad ?? '',
                            'pueblo_nacionalidad'     => $ben->pueblo_nacionalidad ?? '',
                            'movilidad_humana'        => (bool) $ben->movilidad_humana,
                            'provincia'               => $ben->provincia->detalle ?? '-',
                            'canton'                  => $ben->canton->detalle ?? '-',
                            'parroquia'               => $ben->parroquia->parroquia ?? '-',
                            'cantidad'                => (int) ($ben->cantidad ?? 1),
                            'beneficio_recibido'      => $ben->beneficio_recibido ?? '',
                        ];
                    })
                : collect();

            // 9. Rúbricas de evaluación
            $evaluacionesRubrica = collect();
            if ($informeId && Schema::hasTable('invi_informe_evaluaciones_rubrica')) {
                $evaluacionesRubrica = DB::table('invi_informe_evaluaciones_rubrica')
                    ->where('informe_id', $informeId)
                    ->get();
            }

            // 10. Evidencias fotográficas
            $evidencias = $informeId
                ? Invi_informe_evidencias::where('informe_id', $informeId)
                    ->get()
                    ->map(function ($ev) {
                        $rutaOriginal = ltrim((string) $ev->ruta_archivo, '/');
                        $base64Src = null;
                        $ext = strtolower(pathinfo($rutaOriginal, PATHINFO_EXTENSION));
                        $esImagen = strtoupper((string) $ev->tipo_archivo) === 'IMAGEN'
                            || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);

                        if ($rutaOriginal !== '' && $esImagen) {
                            $rutaSinPrefijo = preg_replace('#^(public|storage)/#i', '', $rutaOriginal);
                            $rutasProbar = array_unique(array_filter([
                                $rutaOriginal,
                                $rutaSinPrefijo,
                                'vinculacion/evidencias/' . basename($rutaOriginal),
                            ]));

                            foreach (['public', 'local'] as $disco) {
                                foreach ($rutasProbar as $candidata) {
                                    if (Storage::disk($disco)->exists($candidata)) {
                                        $contenido = Storage::disk($disco)->get($candidata);
                                        $mime = in_array($ext, ['jpg', 'jpeg']) ? 'image/jpeg' : 'image/png';
                                        $base64Src = 'data:' . $mime . ';base64,' . base64_encode($contenido);
                                        break 2;
                                    }
                                }
                            }
                        }

                        return [
                            'tipo_archivo'         => $ev->tipo_archivo,
                            'nombre_archivo'       => basename($rutaOriginal),
                            'base64_src'           => $base64Src,
                            'fecha_formateada'     => $ev->fecha_impronta_foto
                                ? Carbon::parse($ev->fecha_impronta_foto)->format('d/m/Y H:i')
                                : '',
                            'descripcion_pie_foto' => $ev->descripcion_pie_foto ?? '',
                            'coordenadas_lat_lng'  => $ev->coordenadas_lat_lng ?? '',
                        ];
                    })
                : collect();

            // 11. Membretes institucionales
            $fondoVertical = $this->obtenerFondoMembreteBase64('vertical');
            $fondoHorizontal = $this->obtenerFondoMembreteBase64('horizontal') ?? $fondoVertical;

            return response()->json([
                'error'        => false,
                'habilitacion' => [
                    'id_habilitacion'        => $hab->id_habilitacion,
                    'mes'                    => $hab->mes,
                    'anio'                   => $hab->anio,
                    'estado'                 => $hab->estado,
                    'porcentaje_llenado'     => $hab->porcentaje_llenado,
                    'observaciones_revision' => $hab->observaciones_revision,
                    'periodo_lectivo'        => $hab->periodoLectivo->DescPerLec ?? ($hab->idper ?? 'N/A'),
                ],
                'plantilla' => [
                    'codigo_formato' => $hab->plantilla->codigo_formato ?? 'ANEXO',
                    'nombre_formato' => $hab->plantilla->nombre_formato ?? 'Informe de Vinculación',
                ],
                'proyecto'  => $hab->proyecto,
                'informe'   => $hab->informe,
                'variables' => $variables,
                'campos'    => $camposOrdenados,
                'datos_operativos' => [
                    'programa_nombre'                => $nombrePrograma,
                    'facultad_nombre'                => $facultadNombre,
                    'decano_nombre'                  => $decanoNombre,
                    'carrera_nombre'                 => $carreraNombre,
                    'mes_nombre'                     => $mesNombre,
                    'director_nombre'                => $directorNombre,
                    'subdirector_nombre'             => $subdirectorNombre,
                    'docente_tutor_nombre'           => $docenteTutorNombre,
                    'responsable_vinculacion_nombre' => $responsableVinculacionNombre,
                    'integrantes'                    => $listaIntegrantes,
                    'actividades_seguimiento'        => $actividadesSeguimiento,
                    'actividades_docentes'           => $docentesUnicos,
                    'detalle_actividades_docentes'   => $detalleActividadesDocentes,
                    'asistencia_estudiantes'         => $asistenciaEstudiantes,
                    'beneficiarios'                  => $beneficiarios,
                    'evaluaciones_rubrica'           => $evaluacionesRubrica,
                    'evidencias'                     => $evidencias,
                ],
                'membretes' => [
                    'vertical'   => $fondoVertical,
                    'horizontal' => $fondoHorizontal,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al obtener datos para PDF oficial: ' . $e->getMessage(), [
                'id_habilitacion' => $idHabilitacion,
                'linea'           => $e->getLine(),
            ]);

            return response()->json([
                'error'   => true,
                'mensaje' => 'Error al obtener los datos del informe: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Formatea el nombre del docente con su título de pregrado (3er nivel) y posgrado (4to nivel).
     */
    private function formatearPersonaConTitulo($persona, ?string $fallback = ''): string
    {
        if (!$persona) {
            return (string) $fallback;
        }

        $esMujer = strtoupper(trim((string) ($persona->GeneroPer ?? ''))) === 'F';
        $titulos = $persona->titulos ?? collect();

        $tituloGrado = $titulos->first(function ($titulo) {
            return optional($titulo->nivel)->nv_numnivel == 3;
        });

        $tituloPosgrado = $titulos->first(function ($titulo) {
            return optional($titulo->nivel)->nv_numnivel == 4;
        });

        $prefijoNombre = '';
        $sufijoNombre = '';

        // Prefijo (3er nivel)
        if ($tituloGrado) {
            $textoGrado = mb_strtolower((string) $tituloGrado->ad_titulo, 'UTF-8');

            if (str_contains($textoGrado, 'licencia')) {
                $prefijoNombre = $esMujer ? 'Lcda.' : 'Lcdo.';
            } elseif (
                str_contains($textoGrado, 'ingenier') || str_contains($textoGrado, 'ing.') ||
                str_contains($textoGrado, 'ingeniería') || str_contains($textoGrado, 'tecnolog')
            ) {
                $prefijoNombre = 'Ing.';
            } elseif (str_contains($textoGrado, 'econom') || str_contains($textoGrado, 'econ.')) {
                $prefijoNombre = 'Econ.';
            } elseif (str_contains($textoGrado, 'abogad') || str_contains($textoGrado, 'abg.')) {
                $prefijoNombre = 'Abg.';
            } elseif (str_contains($textoGrado, 'arquitect') || str_contains($textoGrado, 'arq.')) {
                $prefijoNombre = 'Arq.';
            } else {
                $prefijoNombre = 'Prof.';
            }
        } else {
            $prefijoNombre = $esMujer ? 'Sra.' : 'Sr.';
        }

        // Sufijo (4to nivel)
        if ($tituloPosgrado) {
            $textoPosgrado = mb_strtolower((string) $tituloPosgrado->ad_titulo, 'UTF-8');

            if (str_contains($textoPosgrado, 'phd') || str_contains($textoPosgrado, 'doctorado') || str_contains($textoPosgrado, 'doctor')) {
                $sufijoNombre = ', PhD';
            } elseif (str_contains($textoPosgrado, 'msc') || str_contains($textoPosgrado, 'science') || str_contains($textoPosgrado, 'ciencias')) {
                $sufijoNombre = ', MSc.';
            } else {
                $sufijoNombre = ', Mgtr.';
            }
        }

        $nombreRaw = trim(
            ($persona->NombInfPer ?? '') . ' ' .
            ($persona->ApellInfPer ?? '') . ' ' .
            ($persona->ApellMatInfPer ?? '')
        );
        $nombresFormateados = mb_convert_case(mb_strtolower($nombreRaw, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');

        return trim("{$prefijoNombre} {$nombresFormateados}{$sufijoNombre}") ?: (string) $fallback;
    }

    private function obtenerFondoMembreteBase64(string $orientacion = 'vertical'): ?string
    {
        $rutasCandidatas = $orientacion === 'horizontal'
            ? [
                'vinculacion/membrete_horizontal.png',
                'vinculacion/membrete_horizontal.jpg',
                'vinculacion/membrete.png',
                'vinculacion/membrete.jpg',
            ]
            : [
                'vinculacion/membrete.png',
                'vinculacion/membrete.jpg',
                'vinculacion/membrete_vertical.png',
                'vinculacion/membrete_vertical.jpg',
            ];

        foreach (['public', 'local'] as $disco) {
            foreach ($rutasCandidatas as $ruta) {
                if (Storage::disk($disco)->exists($ruta)) {
                    $binario = Storage::disk($disco)->get($ruta);
                    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
                    $mime = in_array($ext, ['jpg', 'jpeg']) ? 'image/jpeg' : 'image/png';
                    return 'data:' . $mime . ';base64,' . base64_encode($binario);
                }
            }
        }

        return null;
    }

    public function subirPdfFirmado(Request $request, $idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::with(['proyectoFormato', 'plantilla', 'proyecto'])->find($idHabilitacion);
        if (!$hab) {
            return response()->json(['error' => true, 'mensaje' => 'Informe no encontrado.'], 404);
        }

        $permiso = $this->verificarPermisoDocente((int) $hab->proyect_id);
        if (!$permiso['es_director']) {
            return response()->json(['error' => true, 'mensaje' => 'Solo el Director(a) puede subir el informe firmado.'], 403);
        }

        if (!in_array($hab->estado, ['LISTO_IMPRIMIR', 'FIRMADO'])) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Solo puedes subir el PDF firmado cuando el informe haya sido aprobado sin observaciones.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validator = Validator::make($request->all(), [
            'archivo_pdf' => 'required|file|mimes:pdf|max:15360',
        ], [
            'archivo_pdf.required' => 'Selecciona el archivo PDF firmado.',
            'archivo_pdf.mimes'    => 'El archivo debe estar en formato PDF.',
            'archivo_pdf.max'      => 'El archivo PDF no debe superar los 15 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => $validator->errors()->first(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($hab->ruta_pdf_firmado && Storage::disk('public')->exists($hab->ruta_pdf_firmado)) {
            Storage::disk('public')->delete($hab->ruta_pdf_firmado);
        }

        $archivo = $request->file('archivo_pdf');
        $nombreArchivo = sprintf(
            'FIRMADO_%s_%s_HAB%d_%s.pdf',
            $hab->plantilla->codigo_formato ?? 'ANEXO',
            $hab->proyecto->proyect_cod ?? $hab->proyect_id,
            $hab->id_habilitacion,
            time()
        );

        $ruta = $archivo->storeAs("vinculacion/pdf_firmados/{$hab->proyect_id}", $nombreArchivo, 'public');

        $hab->update([
            'ruta_pdf_firmado'     => $ruta,
            'fecha_subida_firmado' => Carbon::now(),
            'estado'               => 'FIRMADO',
        ]);

        if ($hab->proyectoFormato) {
            $hab->proyectoFormato->update([
                'ruta_pdf_generado' => $ruta,
                'estado_llenado'    => 'FIRMADO',
            ]);
        }

        return response()->json([
            'error'   => false,
            'mensaje' => 'PDF firmado subido y registrado correctamente.',
        ]);
    }

    public function descargarPdfFirmado($idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::find($idHabilitacion);
        if (!$hab || empty($hab->ruta_pdf_firmado) || !Storage::disk('public')->exists($hab->ruta_pdf_firmado)) {
            return response()->json(['error' => true, 'mensaje' => 'No se encontró el archivo PDF firmado.'], 404);
        }

        $contenido = Storage::disk('public')->get($hab->ruta_pdf_firmado);
        $nombreArchivo = basename($hab->ruta_pdf_firmado);

        return response($contenido, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nombreArchivo}\"",
        ]);
    }

    // =========================================================================
    // MÉTODOS PRIVADOS
    // =========================================================================

    private function obtenerCatalogosProyecto(int $proyectId, string $nombrePrograma): array
    {
        $objetivos = DB::table('invi_obj_proy')
            ->where('proyect_id', $proyectId)
            ->orderBy('id_obj_proy')
            ->get();

        $subactividadesPorAct = DB::table('invi_subactividad as s')
            ->join('invi_actividades as a', 'a.id_actividades', '=', 's.id_actividades')
            ->where('a.proyect_id', $proyectId)
            ->select('s.*')
            ->orderBy('s.id_subactividad')
            ->get()
            ->groupBy('id_actividades');

        $aniosSet = [];

        $actividades = DB::table('invi_actividades as a')
            ->leftJoin('invi_obj_proy as o', 'o.id_obj_proy', '=', 'a.id_obj_proy')
            ->where('a.proyect_id', $proyectId)
            ->select(
                'a.*',
                'o.detalle_obj_proy',
                'o.tipo_obj_proy'
            )
            ->orderBy('a.id_obj_proy')
            ->orderBy('a.id_actividades')
            ->get()
            ->map(function ($act) use ($subactividadesPorAct, &$aniosSet) {
                $subs = $subactividadesPorAct->get($act->id_actividades, collect())->values();
                $horasSubAsignadas = (int) $subs->sum('horas');
                $horasAct = (int) ($act->horas ?? 0);

                $anioEtiqueta = trim((string) ($act->detalle_anio ?? ''));
                if ($anioEtiqueta === '' && !empty($act->fecha_desde)) {
                    $anioEtiqueta = Carbon::parse($act->fecha_desde)->format('Y');
                }
                if ($anioEtiqueta === '') {
                    $anioEtiqueta = 'General';
                }
                $aniosSet[$anioEtiqueta] = true;

                $act->anio_actividad = $anioEtiqueta;
                $act->subactividades = $subs;
                $act->horas_sub_asignadas = $horasSubAsignadas;
                $act->horas_sub_disponibles = max(0, $horasAct - $horasSubAsignadas);
                return $act;
            });

        $aniosDisponibles = array_keys($aniosSet);
        sort($aniosDisponibles);

        $docentesProyecto = DB::table('invi_detalle_integrante as di')
            ->join('informacionpersonal_d as doc', 'doc.CIInfPer', '=', 'di.ciinfper_doc')
            ->leftJoin('invi_funcion as f', 'f.id_funcion', '=', 'di.id_funcion')
            ->where('di.proyect_id', $proyectId)
            ->whereNotNull('di.ciinfper_doc')
            ->where('di.ciinfper_doc', '!=', '')
            ->where(function ($q) {
                $q->where('di.estado', 1)->orWhereNull('di.estado');
            })
            ->where(function ($q) {
                $q->whereNull('di.reemplazado')->orWhere('di.reemplazado', 0);
            })
            ->select(
                'di.id_deta_invi_proyect',
                'di.ciinfper_doc',
                'di.horas as horas_asignadas',
                'di.id_funcion',
                'di.es_coordinador',
                'f.nombre_funcion',
                'doc.NombInfPer',
                'doc.ApellInfPer',
                'doc.ApellMatInfPer'
            )
            ->get()
            ->map(function ($d) {
                $d->nombre_completo = trim("{$d->ApellInfPer} {$d->ApellMatInfPer} {$d->NombInfPer}");
                $d->es_director = $this->esFuncionDirector($d->nombre_funcion, $d->es_coordinador);
                return $d;
            });

        $director = $docentesProyecto->firstWhere('es_director', true);

        $estudiantesProyecto = DB::table('invi_detalle_integrante as di')
            ->join('informacionpersonal as est', 'est.CIInfPer', '=', 'di.ciinfper_est')
            ->leftJoin('carrera as c', 'c.idCarr', '=', 'di.idCarr')
            ->where('di.proyect_id', $proyectId)
            ->whereNotNull('di.ciinfper_est')
            ->where('di.ciinfper_est', '!=', '')
            ->select(
                'di.ciinfper_est as CIInfPer',
                'di.horas as horas_asignadas',
                'est.NombInfPer',
                'est.ApellInfPer',
                'est.ApellMatInfPer',
                'c.NombCarr'
            )
            ->get()
            ->map(function ($e) {
                $e->nombre_completo = trim("{$e->ApellInfPer} {$e->ApellMatInfPer} {$e->NombInfPer}");
                return $e;
            });

        // Catálogos geográficos (Provincia -> Cantón -> Parroquia)
        $provincias = Provincia::orderBy('detalle')->get(['id_provincia', 'codigo', 'detalle', 'region']);
        $cantones = Canton::orderBy('detalle')->get(['id_canton', 'codigo', 'detalle', 'codigoprovincia']);
        $parroquias = Parroquia::orderBy('parroquia')->get(['idparroquia', 'parroquia', 'codigoparroquia', 'codigocanton', 'tipoparroquia']);

        return [
            'programa_nombre'       => $nombrePrograma,
            'director_nombre'       => $director ? $director->nombre_completo : 'No asignado',
            'objetivos'             => $objetivos,
            'anios_actividades'     => $aniosDisponibles,
            'actividades'           => $actividades,
            'docentes_proyecto'     => $docentesProyecto,
            'estudiantes_proyecto'  => $estudiantesProyecto,
            'provincias'            => $provincias,
            'cantones'              => $cantones,
            'parroquias'            => $parroquias,
        ];
    }

    private function verificarPermisoDocente(int $proyectId): array
    {
        $user = auth('api')->user() ?? auth('docente')->user();
        $ci = $user ? ($user->ciinfper ?? $user->CIInfPer ?? null) : null;

        if (!$ci) {
            return ['pertenece' => false, 'es_director' => false, 'funcion' => null, 'ci' => null];
        }

        $integrantes = DB::table('invi_detalle_integrante as di')
            ->leftJoin('invi_funcion as f', 'f.id_funcion', '=', 'di.id_funcion')
            ->where('di.proyect_id', $proyectId)
            ->where('di.ciinfper_doc', $ci)
            ->where(function ($q) {
                $q->where('di.estado', 1)->orWhereNull('di.estado');
            })
            ->where(function ($q) {
                $q->whereNull('di.reemplazado')->orWhere('di.reemplazado', 0);
            })
            ->select('di.*', 'f.nombre_funcion')
            ->get();

        if ($integrantes->isEmpty()) {
            return ['pertenece' => false, 'es_director' => false, 'funcion' => null, 'ci' => $ci];
        }

        $registroDirector = $integrantes->first(
            fn($item) => $this->esFuncionDirector($item->nombre_funcion, $item->es_coordinador)
        );
        $integrante = $registroDirector ?? $integrantes->first();

        return [
            'pertenece'   => true,
            'es_director' => (bool) $registroDirector,
            'funcion'     => $integrante->nombre_funcion ?? '',
            'ci'          => $ci,
        ];
    }

    private function esFuncionDirector(?string $nombreFuncion, $esCoordinador = 0): bool
    {
        $fn = trim(mb_strtolower((string) $nombreFuncion));

        if (
            $fn !== '' &&
            !str_contains($fn, 'codirector') &&
            !str_contains($fn, 'co-director') &&
            !str_contains($fn, 'subdirector')
        ) {
            if (str_contains($fn, 'director')) {
                return true;
            }
        }

        if ($fn === '' && (int) $esCoordinador === 1) {
            return true;
        }

        return false;
    }

    private function sincronizarMatrices(int $proyectId, int $informeId, Request $request): void
    {
        // 1. Seguimiento de Actividades y Subactividades
        if ($request->has('actividades_seguimiento')) {
            $filas = json_decode((string) $request->input('actividades_seguimiento'), true);
            if (is_array($filas)) {
                $actividadesMap = DB::table('invi_actividades')
                    ->where('proyect_id', $proyectId)
                    ->get()
                    ->keyBy('id_actividades');

                $subactividadesMap = DB::table('invi_subactividad as s')
                    ->join('invi_actividades as a', 'a.id_actividades', '=', 's.id_actividades')
                    ->where('a.proyect_id', $proyectId)
                    ->select('s.*')
                    ->get()
                    ->keyBy('id_subactividad');

                $filasValidas = [];
                $estadosPermitidos = ['EN_PROCESO', 'CONCLUIDA', 'NO_CONCLUIDA', 'REPROGRAMADA'];
                $horasEjecutadasSubPorAct = [];
                $fechasRealesActividad = [];

                foreach ($filas as $f) {
                    $idAct = !empty($f['id_actividades']) ? (int) $f['id_actividades'] : null;
                    $idSub = !empty($f['id_subactividad']) ? (int) $f['id_subactividad'] : null;
                    if ($idAct && !$idSub) {
                        $fechasRealesActividad[$idAct] = [
                            'inicio' => !empty($f['fecha_inicio_real']) ? $f['fecha_inicio_real'] : null,
                            'fin'    => !empty($f['fecha_fin_real']) ? $f['fecha_fin_real'] : null,
                        ];
                    }
                }

                foreach ($filas as $idx => $f) {
                    $numFila = $idx + 1;
                    $idActividad = !empty($f['id_actividades']) ? (int) $f['id_actividades'] : null;
                    $idSubactividad = !empty($f['id_subactividad']) ? (int) $f['id_subactividad'] : null;
                    $horas = (int) round((float) ($f['horas_ejecutadas'] ?? 0));
                    $obs = trim((string) ($f['observaciones'] ?? ''));
                    $presUtlvte = (float) ($f['presupuesto_real_utlvte'] ?? 0);
                    $presBenef = (float) ($f['presupuesto_real_beneficiario'] ?? 0);

                    if (empty($idActividad) && $horas === 0 && $obs === '' && $presUtlvte === 0.0 && $presBenef === 0.0) {
                        continue;
                    }

                    if (empty($idActividad) || !$actividadesMap->has($idActividad)) {
                        throw new \InvalidArgumentException(
                            "En la Matriz de Actividades (fila #{$numFila}), debes seleccionar una actividad válida del proyecto."
                        );
                    }

                    $actObj = $actividadesMap->get($idActividad);

                    if (!empty($idSubactividad)) {
                        $subObj = $subactividadesMap->get($idSubactividad);
                        if (!$subObj || (int) $subObj->id_actividades !== $idActividad) {
                            throw new \InvalidArgumentException(
                                "En la fila #{$numFila}, la subactividad seleccionada no pertenece a la actividad indicada."
                            );
                        }

                        $horasEjecutadasSubPorAct[$idActividad] = ($horasEjecutadasSubPorAct[$idActividad] ?? 0) + $horas;
                        $limiteHorasAct = (int) ($actObj->horas ?? 0);

                        if ($limiteHorasAct > 0 && $horasEjecutadasSubPorAct[$idActividad] > $limiteHorasAct) {
                            throw new \InvalidArgumentException(
                                "La suma de horas ejecutadas de las subactividades ({$horasEjecutadasSubPorAct[$idActividad]}h) supera las {$limiteHorasAct}h planificadas de la actividad \"{$actObj->nom_actividad}\"."
                            );
                        }

                        if (isset($fechasRealesActividad[$idActividad])) {
                            $rangoAct = $fechasRealesActividad[$idActividad];
                            if (!empty($f['fecha_inicio_real']) && !empty($rangoAct['inicio'])) {
                                if (Carbon::parse($f['fecha_inicio_real'])->lt(Carbon::parse($rangoAct['inicio']))) {
                                    throw new \InvalidArgumentException(
                                        "En la fila #{$numFila}, la fecha real de inicio de la subactividad no puede ser anterior al inicio real de su actividad ({$rangoAct['inicio']})."
                                    );
                                }
                            }
                            if (!empty($f['fecha_fin_real']) && !empty($rangoAct['fin'])) {
                                if (Carbon::parse($f['fecha_fin_real'])->gt(Carbon::parse($rangoAct['fin']))) {
                                    throw new \InvalidArgumentException(
                                        "En la fila #{$numFila}, la fecha real de fin de la subactividad no puede superar el fin real de su actividad ({$rangoAct['fin']})."
                                    );
                                }
                            }
                        }
                    }

                    $presTotal = round($presUtlvte + $presBenef, 2);
                    $estadoCumplimiento = strtoupper((string) ($f['estado_cumplimiento'] ?? 'EN_PROCESO'));
                    if (!in_array($estadoCumplimiento, $estadosPermitidos)) {
                        $estadoCumplimiento = 'EN_PROCESO';
                    }

                    $filasValidas[] = [
                        'informe_id'                    => $informeId,
                        'id_actividades'                => $idActividad,
                        'id_subactividad'               => $idSubactividad,
                        'fecha_inicio_real'             => !empty($f['fecha_inicio_real']) ? $f['fecha_inicio_real'] : null,
                        'fecha_fin_real'                => !empty($f['fecha_fin_real']) ? $f['fecha_fin_real'] : null,
                        'horas_ejecutadas'              => $horas,
                        'presupuesto_real_utlvte'       => $presUtlvte,
                        'presupuesto_real_beneficiario' => $presBenef,
                        'presupuesto_real_total'        => $presTotal,
                        'porcentaje_cumplimiento'       => (float) ($f['porcentaje_cumplimiento'] ?? 0),
                        'estado_cumplimiento'           => $estadoCumplimiento,
                        'responsable_ejecucion'         => $f['responsable_ejecucion'] ?? null,
                        'documento_evidencia_ref'       => $f['documento_evidencia_ref'] ?? null,
                        'observaciones'                 => $obs !== '' ? $obs : null,
                    ];
                }

                Invi_informe_actividades_seguimiento::where('informe_id', $informeId)->delete();
                foreach ($filasValidas as $registro) {
                    Invi_informe_actividades_seguimiento::create($registro);
                }
            }
        }

        // 2. Actividades y Subactividades por Docente (`invi_informe_actividades_docentes`)
        if ($request->has('actividades_docentes') && Schema::hasTable('invi_informe_actividades_docentes')) {
            $filas = json_decode((string) $request->input('actividades_docentes'), true);
            if (is_array($filas)) {
                $subactividadesMap = DB::table('invi_subactividad as s')
                    ->join('invi_actividades as a', 'a.id_actividades', '=', 's.id_actividades')
                    ->where('a.proyect_id', $proyectId)
                    ->select('s.*')
                    ->get()
                    ->keyBy('id_subactividad');

                $registrosDocentesValidos = [];

                foreach ($filas as $f) {
                    $ci = trim((string) ($f['CIInfPer'] ?? $f['ciinfper'] ?? ''));
                    if ($ci === '') {
                        continue;
                    }

                    $idAct = !empty($f['id_actividades']) ? (int) $f['id_actividades'] : null;
                    $idSub = !empty($f['id_subactividad']) ? (int) $f['id_subactividad'] : null;

                    if (empty($idAct) && empty($idSub)) {
                        continue;
                    }

                    if (!empty($idSub) && empty($idAct) && $subactividadesMap->has($idSub)) {
                        $idAct = (int) $subactividadesMap->get($idSub)->id_actividades;
                    }

                    if (empty($idAct) || empty($idSub) || !$subactividadesMap->has($idSub)) {
                        throw new \InvalidArgumentException(
                            "Para registrar la actividad del docente (CI: {$ci}), debes seleccionar tanto la actividad como su subactividad."
                        );
                    }

                    $subObj = $subactividadesMap->get($idSub);
                    $fechaInicio = !empty($f['fecha_inicio'])
                        ? $f['fecha_inicio']
                        : ($subObj->fecha_desde ?: Carbon::now()->toDateString());
                    $fechaFin = !empty($f['fecha_fin'])
                        ? $f['fecha_fin']
                        : ($subObj->fecha_hasta ?: $fechaInicio);

                    if (Carbon::parse($fechaFin)->lt(Carbon::parse($fechaInicio))) {
                        throw new \InvalidArgumentException(
                            "En la actividad del docente (CI: {$ci}), la fecha fin no puede ser anterior a la fecha de inicio."
                        );
                    }

                    $registrosDocentesValidos[] = [
                        'informe_id'      => $informeId,
                        'CIInfPer'        => $ci,
                        'numero_semana'   => max(1, (int) ($f['numero_semana'] ?? 1)),
                        'fecha_inicio'    => $fechaInicio,
                        'fecha_fin'       => $fechaFin,
                        'numero_horas'    => max(0, (int) ($f['numero_horas'] ?? 0)),
                        'id_actividades'  => $idAct,
                        'id_subactividad' => $idSub,
                        'observaciones'   => !empty($f['observaciones']) ? trim((string) $f['observaciones']) : null,
                    ];
                }

                DB::table('invi_informe_actividades_docentes')
                    ->where('informe_id', $informeId)
                    ->delete();

                foreach ($registrosDocentesValidos as $regDoc) {
                    DB::table('invi_informe_actividades_docentes')->insert($regDoc);
                }
            }
        }

        // 3. Asistencia y Participación de Estudiantes (`invi_informe_asistencia_estudiantes`)
        if ($request->has('asistencia_estudiantes')) {
            $filas = json_decode((string) $request->input('asistencia_estudiantes'), true);
            if (is_array($filas)) {
                $estadosEvalPermitidos = ['APRUEBA', 'REPRUEBA', 'EN_PROCESO'];
                Invi_informe_asistencia_estudiantes::where('informe_id', $informeId)->delete();

                foreach ($filas as $f) {
                    $ciEst = trim((string) ($f['CIInfPer'] ?? $f['ciinfper'] ?? ''));
                    if ($ciEst === '') {
                        continue;
                    }

                    $estadoEval = strtoupper((string) ($f['estado_evaluacion'] ?? 'EN_PROCESO'));
                    if (!in_array($estadoEval, $estadosEvalPermitidos)) {
                        $estadoEval = 'EN_PROCESO';
                    }

                    $obsEst = trim((string) ($f['observaciones'] ?? ''));

                    Invi_informe_asistencia_estudiantes::create([
                        'informe_id'        => $informeId,
                        'CIInfPer'          => $ciEst,
                        'horas_asignadas'   => max(0, (int) ($f['horas_asignadas'] ?? 0)),
                        'horas_cumplidas'   => max(0, (int) ($f['horas_cumplidas'] ?? 0)),
                        'asistio_sesion'    => isset($f['asistio_sesion']) ? ((bool) $f['asistio_sesion'] ? 1 : 0) : 1,
                        'fecha_registro'    => !empty($f['fecha_registro']) ? $f['fecha_registro'] : Carbon::now()->toDateString(),
                        'estado_evaluacion' => $estadoEval,
                        'observaciones'     => $obsEst !== '' ? mb_substr($obsEst, 0, 255) : null,
                    ]);
                }
            }
        }

        // 4. Beneficiarios (`invi_informe_beneficiarios`)
        if ($request->has('beneficiarios')) {
            $filas = json_decode((string) $request->input('beneficiarios'), true);
            if (is_array($filas)) {
                $tiposBenPermitidos = ['DIRECTO', 'INDIRECTO'];
                $sexosPermitidos = ['MASCULINO', 'FEMENINO', 'OTRO', 'NO_APLICA'];

                Invi_informe_beneficiarios::where('informe_id', $informeId)->delete();

                foreach ($filas as $f) {
                    $nombres = trim((string) ($f['nombres_apellidos'] ?? ''));
                    $cedula = trim((string) ($f['cedula_identidad'] ?? ''));
                    $grupo = trim((string) ($f['grupo_comunidad_entidad'] ?? ''));

                    if ($nombres === '' && $cedula === '' && $grupo === '') {
                        continue;
                    }

                    $tipoBen = strtoupper((string) ($f['tipo_beneficiario'] ?? 'DIRECTO'));
                    if (!in_array($tipoBen, $tiposBenPermitidos)) {
                        $tipoBen = 'DIRECTO';
                    }

                    $sexo = strtoupper((string) ($f['sexo'] ?? 'NO_APLICA'));
                    if (!in_array($sexo, $sexosPermitidos)) {
                        $sexo = 'NO_APLICA';
                    }

                    $tieneDisc = !empty($f['tiene_discapacidad']) ? 1 : 0;
                    $gradoDisc = trim((string) ($f['tipo_grado_discapacidad'] ?? ''));
                    $pueblo = trim((string) ($f['pueblo_nacionalidad'] ?? ''));
                    $beneficio = trim((string) ($f['beneficio_generado'] ?? ''));

                    Invi_informe_beneficiarios::create([
                        'informe_id'              => $informeId,
                        'tipo_beneficiario'       => $tipoBen,
                        'nombres_apellidos'       => $nombres !== '' ? $nombres : null,
                        'cedula_identidad'        => $cedula !== '' ? $cedula : null,
                        'sexo'                    => $sexo,
                        'edad'                    => isset($f['edad']) && $f['edad'] !== '' && $f['edad'] !== null ? (int) $f['edad'] : null,
                        'tiene_discapacidad'      => $tieneDisc,
                        'tipo_grado_discapacidad' => ($tieneDisc === 1 && $gradoDisc !== '') ? $gradoDisc : null,
                        'pueblo_nacionalidad'     => $pueblo !== '' ? $pueblo : 'MESTIZO',
                        'movilidad_humana'        => !empty($f['movilidad_humana']) ? 1 : 0,
                        'id_provincia'            => !empty($f['id_provincia']) ? (int) $f['id_provincia'] : null,
                        'id_canton'               => !empty($f['id_canton']) ? (int) $f['id_canton'] : null,
                        'idparroquia'             => !empty($f['idparroquia']) ? (int) $f['idparroquia'] : null,
                        'grupo_comunidad_entidad' => $grupo !== '' ? $grupo : null,
                        'cantidad_personas'       => max(1, (int) ($f['cantidad_personas'] ?? 1)),
                        'beneficio_generado'      => $beneficio !== '' ? $beneficio : null,
                    ]);
                }
            }
        }

        // 5. Evidencias fotográficas
        if ($request->has('evidencias_existentes')) {
            $existentes = json_decode((string) $request->input('evidencias_existentes'), true);
            if (is_array($existentes)) {
                $idsConservar = [];

                foreach ($existentes as $evItem) {
                    $idEv = !empty($evItem['id']) ? (int) $evItem['id'] : null;
                    if (!$idEv) {
                        continue;
                    }

                    $registroEv = Invi_informe_evidencias::where('informe_id', $informeId)
                        ->where('id', $idEv)
                        ->first();

                    if ($registroEv) {
                        $idsConservar[] = $idEv;

                        try {
                            $fechaImpronta = !empty($evItem['fecha_impronta_foto'])
                                ? Carbon::parse($evItem['fecha_impronta_foto'])->format('Y-m-d H:i:s')
                                : $registroEv->fecha_impronta_foto;
                        } catch (\Exception $e) {
                            $fechaImpronta = $registroEv->fecha_impronta_foto;
                        }

                        $desc = trim((string) ($evItem['descripcion_pie_foto'] ?? ''));
                        $coords = trim((string) ($evItem['coordenadas_lat_lng'] ?? ''));

                        $registroEv->update([
                            'fecha_impronta_foto'  => $fechaImpronta,
                            'descripcion_pie_foto' => $desc !== '' ? mb_substr($desc, 0, 255) : null,
                            'coordenadas_lat_lng'  => $coords !== '' ? mb_substr($coords, 0, 100) : null,
                        ]);
                    }
                }

                // Eliminar archivos y registros quitados por el usuario
                $paraEliminar = Invi_informe_evidencias::where('informe_id', $informeId)
                    ->when(!empty($idsConservar), fn($q) => $q->whereNotIn('id', $idsConservar))
                    ->get();

                foreach ($paraEliminar as $evDel) {
                    if ($evDel->ruta_archivo && Storage::disk('public')->exists($evDel->ruta_archivo)) {
                        Storage::disk('public')->delete($evDel->ruta_archivo);
                    }
                    $evDel->delete();
                }
            }
        }

        if ($request->hasFile('evidencias_fotos')) {
            $descripciones = $request->input('evidencias_descripciones', []);
            $fechas = $request->input('evidencias_fechas', []);
            $coordenadas = $request->input('evidencias_coordenadas', []);

            foreach ($request->file('evidencias_fotos') as $idx => $archivo) {
                $mime = strtolower((string) $archivo->getMimeType());
                $ext = strtolower((string) $archivo->getClientOriginalExtension());

                if ($ext === 'pdf' || str_contains($mime, 'pdf')) {
                    $tipoArchivo = 'PDF';
                } elseif (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $tipoArchivo = 'IMAGEN';
                } else {
                    $tipoArchivo = 'DOCUMENTO';
                }

                try {
                    $fechaImpronta = !empty($fechas[$idx])
                        ? Carbon::parse($fechas[$idx])->format('Y-m-d H:i:s')
                        : Carbon::now()->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    $fechaImpronta = Carbon::now()->format('Y-m-d H:i:s');
                }

                $desc = trim((string) ($descripciones[$idx] ?? 'Evidencia de ejecución'));
                $coords = trim((string) ($coordenadas[$idx] ?? ''));
                $path = $archivo->store("vinculacion/evidencias/{$informeId}", 'local');

                Invi_informe_evidencias::create([
                    'informe_id'           => $informeId,
                    'ruta_archivo'         => $path,
                    'tipo_archivo'         => $tipoArchivo,
                    'fecha_impronta_foto'  => $fechaImpronta,
                    'descripcion_pie_foto' => $desc !== '' ? mb_substr($desc, 0, 255) : null,
                    'coordenadas_lat_lng'  => $coords !== '' ? mb_substr($coords, 0, 100) : null,
                ]);
            }
        }
    }

    private function calcularPorcentaje(Invi_habilitaciones_informes $hab, int $informeId): float
    {
        $camposManuales = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
            ->where('tipo_origen', 'MANUAL')
            ->get();

        $total = 0;
        $cumplidos = 0;

        if ($camposManuales->isNotEmpty()) {
            $total += $camposManuales->count();
            $cumplidos += Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
                ->where('id_habilitacion', $hab->id_habilitacion)
                ->whereIn('id_campo_plantilla', $camposManuales->pluck('id_campo_plantilla'))
                ->whereNotNull('valor_texto')
                ->where('valor_texto', '!=', '')
                ->count();
        }

        $tablasMatriz = Invi_campos_plantilla::where('id_plantilla', $hab->id_plantilla)
            ->where('tipo_origen', 'SISTEMA')
            ->whereNotIn('tabla_origen', ['invi_proyectos', 'invi_informes', 'invi_programa', 'invi_informe_actividades_docentes'])
            ->pluck('tabla_origen')
            ->unique();

        if ($tablasMatriz->isNotEmpty()) {
            $total += $tablasMatriz->count();
            foreach ($tablasMatriz as $tabla) {
                if (Schema::hasTable($tabla) && DB::table($tabla)->where('informe_id', $informeId)->exists()) {
                    $cumplidos++;
                }
            }
        }

        return $total > 0 ? round(($cumplidos / $total) * 100, 1) : 100.0;
    }

    private function sincronizarVencidosProyecto(int $proyectId): void
    {
        $vencidas = Invi_habilitaciones_informes::where('proyect_id', $proyectId)
            ->whereIn('estado', ['HABILITADO', 'DEVUELTO_OBSERVACIONES'])
            ->where('fecha_limite', '<', Carbon::now())
            ->get();

        foreach ($vencidas as $hab) {
            $tieneDatos = ((float) $hab->porcentaje_llenado) > 0 || !empty($hab->id_informes);
            $hab->update([
                'estado'        => $tieneDatos ? 'ENTREGADO_REVISION' : 'NO_LLENADO',
                'fecha_entrega' => $tieneDatos ? ($hab->fecha_entrega ?? $hab->fecha_limite) : null,
            ]);
        }
    }
}
