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
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class DocenteInformesController extends Controller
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
     * Lista las habilitaciones/informes de un proyecto y verifica si el usuario
     * logueado pertenece al proyecto y tiene rol de Director.
     */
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
                $enPlazo = $hab->fecha_limite ? $ahora->lte($hab->fecha_limite) : false;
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
                    'periodo'                   => $hab->periodoLectivo,
                    'fecha_habilitacion'        => $hab->fecha_habilitacion?->format('Y-m-d H:i'),
                    'fecha_limite'              => $hab->fecha_limite?->format('Y-m-d H:i'),
                    'porcentaje_llenado'        => (float) $hab->porcentaje_llenado,
                    'estado'                    => $hab->estado,
                    'indicaciones_habilitacion' => $hab->indicaciones_habilitacion,
                    'observaciones_revision'    => $hab->observaciones_revision,
                    'fecha_revision'            => $hab->fecha_revision?->format('Y-m-d H:i'),
                    'tiene_pdf_generado'        => !empty($hab->ruta_pdf_generado),
                    'tiene_pdf_firmado'         => !empty($hab->ruta_pdf_firmado),
                    'fecha_subida_firmado'      => $hab->fecha_subida_firmado?->format('Y-m-d H:i'),
                    // Reglas de habilitación en UI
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

    /**
     * Carga la estructura dinámica de campos (SISTEMA y MANUAL) y las matrices
     * operativas de una habilitación para que el Director las llene o corrija.
     */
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

        // Respuestas manuales previas de esta entrega
        $respuestasGuardadas = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
            ->where('id_habilitacion', $hab->id_habilitacion)
            ->pluck('valor_texto', 'id_campo_plantilla');

        $tablasRequeridas = [];
        $camposFormulario = ($hab->plantilla->invi_campos_plantilla ?? collect())->map(function ($campo) use ($respuestasGuardadas, $hab, &$tablasRequeridas) {
            if ($campo->tipo_origen === 'SISTEMA' && !empty($campo->tabla_origen) && !in_array($campo->tabla_origen, ['invi_proyectos', 'invi_informes'])) {
                $tablasRequeridas[] = $campo->tabla_origen;
            }

            $valorSistema = null;
            if ($campo->tipo_origen === 'SISTEMA') {
                if ($campo->tabla_origen === 'invi_proyectos' && $campo->columna_origen) {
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

        // Catálogos propios del proyecto para llenar las matrices
        $actividadesProyecto = Invi_actividades::with('invi_subactividad')
            ->where('proyect_id', $hab->proyect_id)
            ->get();

        $integrantesProyecto = Invi_deta_inte::with(['informacionPersonalD', 'informacionpersonal', 'funciones'])
            ->where('proyect_id', $hab->proyect_id)
            ->get();

        // Matrices ya guardadas en esta habilitación
        $informeId = $hab->id_informes;
        $matrices = [
            'actividades_seguimiento' => $informeId
                ? Invi_informe_actividades_seguimiento::where('informe_id', $informeId)->get()
                : [],
            'actividades_docentes' => $informeId
                ? Invi_informe_actividades_docentes::where('informe_id', $informeId)->orderBy('numero_semana')->get()
                : [],
            'asistencia_estudiantes' => $informeId
                ? Invi_informe_asistencia_estudiantes::where('informe_id', $informeId)->get()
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
            'habilitacion'      => $hab,
            'solo_lectura'      => $soloLectura,
            'tablas_requeridas' => array_values(array_unique($tablasRequeridas)),
            'campos'            => $camposFormulario,
            'matrices'          => $matrices,
            'catalogos_proyecto' => [
                'actividades' => $actividadesProyecto,
                'integrantes' => $integrantesProyecto,
            ],
        ]);
    }

    /**
     * Guarda el llenado del Director (como BORRADOR o ENTREGAR para revisión).
     */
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

        $accion = $request->input('accion', 'BORRADOR'); // BORRADOR | ENTREGAR

        // Si entrega definitivamente, validar campos manuales obligatorios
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
            $resultado = DB::transaction(function () use ($request, $hab, $accion) {
                // 1. Crear o actualizar cabecera en invi_informes
                $informe = $hab->id_informes
                    ? Invi_informes::find($hab->id_informes)
                    : new Invi_informes();

                if (!$informe) {
                    $informe = new Invi_informes();
                }

                $informe->fill([
                    'proyect_id'          => $hab->proyect_id,
                    'id_proyecto_formato' => $hab->id_proyecto_formato,
                    'id_habilitacion'     => $hab->id_habilitacion,
                    'tipo_informe'        => $hab->plantilla->codigo_formato ?? 'INFORME',
                    'parcial'             => $hab->mes ? "Mes {$hab->mes} - {$hab->anio}" : ($hab->anio ?? 'General'),
                    'estado'              => $accion === 'ENTREGAR' ? 'ENTREGADO_REVISION' : $hab->estado,
                    'fecha_presentacion'  => $accion === 'ENTREGAR' ? Carbon::now() : $informe->fecha_presentacion,
                ]);
                $informe->save();

                if (!$hab->id_informes) {
                    $hab->id_informes = $informe->id_informes;
                }

                // 2. Guardar respuestas manuales por id_habilitacion
                $respuestas = $request->input('respuestas_manuales', []);
                foreach ($respuestas as $idCampo => $valorTexto) {
                    Invi_respuestas_manuales_formato::updateOrCreate(
                        [
                            'proyect_id'         => $hab->proyect_id,
                            'id_habilitacion'    => $hab->id_habilitacion,
                            'id_campo_plantilla' => (int) $idCampo,
                        ],
                        [
                            'valor_texto' => is_array($valorTexto) ? json_encode($valorTexto, JSON_UNESCAPED_UNICODE) : $valorTexto,
                        ]
                    );
                }

                // 3. Guardar matrices operativas si fueron enviadas
                $this->sincronizarMatrices($informe->id_informes, $request);

                // 4. Recalcular porcentaje de llenado en tiempo real
                $porcentaje = $this->calcularPorcentaje($hab, $informe->id_informes);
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
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Error al guardar la información del informe: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Genera y descarga el PDF oficial SOLO si el informe fue aprobado sin observaciones
     * (estado = LISTO_IMPRIMIR o FIRMADO).
     */
    public function generarPdfOficial($idHabilitacion)
    {
        $hab = Invi_habilitaciones_informes::with([
            'proyecto.invi_convocatoria',
            'proyecto.invi_detalle_integrante.informacionPersonalD',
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
            return response()->json(['error' => true, 'mensaje' => 'Solo el Director(a) puede generar el PDF oficial.'], 403);
        }

        if (!in_array($hab->estado, ['LISTO_IMPRIMIR', 'FIRMADO'])) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'El PDF solo se genera cuando el informe ha sido revisado sin observaciones y aprobado (Listo para imprimir y firmar).',
            ], Response::HTTP_FORBIDDEN);
        }

        if (!app()->bound('dompdf.wrapper')) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'El motor DomPDF no está instalado en el servidor. Ejecuta: composer require barryvdh/laravel-dompdf',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $respuestas = Invi_respuestas_manuales_formato::where('proyect_id', $hab->proyect_id)
            ->where('id_habilitacion', $hab->id_habilitacion)
            ->pluck('valor_texto', 'id_campo_plantilla');

        $variables = [];
        $camposOrdenados = [];

        foreach ($hab->plantilla->invi_campos_plantilla as $campo) {
            $valor = '';
            if ($campo->tipo_origen === 'MANUAL') {
                $valor = $respuestas->get($campo->id_campo_plantilla, '');
            } elseif ($campo->tabla_origen === 'invi_proyectos' && $campo->columna_origen) {
                $col = $campo->columna_origen;
                $valor = $hab->proyecto->{$col} ?? '';
            } elseif ($campo->tabla_origen === 'invi_informes' && $hab->informe && $campo->columna_origen) {
                $col = $campo->columna_origen;
                $valor = $hab->informe->{$col} ?? '';
            }

            $variables[$campo->clave_campo] = $valor;
            $camposOrdenados[] = [
                'etiqueta' => $campo->etiqueta_campo,
                'clave'    => $campo->clave_campo,
                'origen'   => $campo->tipo_origen,
                'tabla'    => $campo->tabla_origen,
                'columna'  => $campo->columna_origen,
                'valor'    => $valor,
            ];
        }

        $informeId = $hab->id_informes;
        $datosOperativos = [
            'actividades_seguimiento' => $informeId
                ? Invi_informe_actividades_seguimiento::with(['invi_actividades', 'invi_subactividades'])->where('informe_id', $informeId)->get()
                : collect(),
            'actividades_docentes' => $informeId
                ? Invi_informe_actividades_docentes::with(['docentes', 'invi_actividades'])->where('informe_id', $informeId)->orderBy('numero_semana')->get()
                : collect(),
            'asistencia_estudiantes' => $informeId
                ? Invi_informe_asistencia_estudiantes::with(['estudiantes'])->where('informe_id', $informeId)->get()
                : collect(),
            'beneficiarios' => $informeId
                ? Invi_informe_beneficiarios::with(['provincia', 'canton', 'parroquia'])->where('informe_id', $informeId)->get()
                : collect(),
            'evaluaciones_rubrica' => $informeId
                ? Invi_informe_evaluaciones_rubrica::where('informe_id', $informeId)->get()
                : collect(),
            'evidencias' => $informeId
                ? Invi_informe_evidencias::where('informe_id', $informeId)->get()
                : collect(),
        ];

        $vistaBlade = $hab->plantilla->plantilla_blade;
        if (empty($vistaBlade) || !view()->exists($vistaBlade)) {
            $vistaBlade = 'pdf.anexos.generico_dinamico';
        }

        /** @var \Barryvdh\DomPDF\PDF $pdf */
        $pdf = app('dompdf.wrapper');
        $pdf->loadView($vistaBlade, [
            'habilitacion'     => $hab,
            'proyecto'         => $hab->proyecto,
            'plantilla'        => $hab->plantilla,
            'variables'        => $variables,
            'campos'           => $camposOrdenados,
            'datos_operativos' => $datosOperativos,
        ])->setPaper('a4', 'portrait');

        $contenidoPdf = $pdf->output();

        $nombreArchivo = sprintf(
            '%s_%s_HAB%d.pdf',
            $hab->plantilla->codigo_formato ?? 'ANEXO',
            $hab->proyecto->proyect_cod ?? $hab->proyect_id,
            $hab->id_habilitacion
        );
        $rutaRelativa = "vinculacion/pdf_generados/{$hab->proyect_id}/{$nombreArchivo}";

        Storage::disk('public')->put($rutaRelativa, $contenidoPdf);

        $hab->update(['ruta_pdf_generado' => $rutaRelativa]);
        if ($hab->proyectoFormato) {
            $hab->proyectoFormato->update(['ruta_pdf_generado' => $rutaRelativa]);
        }

        return response($contenidoPdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        ]);
    }

    /**
     * Sube el PDF ya firmado por el Director y equipo (solo si el informe está LISTO_IMPRIMIR o FIRMADO).
     */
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
            'archivo_pdf' => 'required|file|mimes:pdf|max:15360', // máx 15 MB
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

    /**
     * Descarga el PDF firmado previamente subido.
     */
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
    // MÉTODOS PRIVADOS DE VALIDACIÓN Y SINCRONIZACIÓN
    // =========================================================================

    private function verificarPermisoDocente(int $proyectId): array
    {
        $user = auth('api')->user() ?? auth('docente')->user();
        $ci = $user ? ($user->ciinfper ?? $user->CIInfPer ?? null) : null;

        if (!$ci) {
            return ['pertenece' => false, 'es_director' => false, 'funcion' => null];
        }

        $integrante = Invi_deta_inte::with('funciones')
            ->where('proyect_id', $proyectId)
            ->where(function ($q) use ($ci) {
                $q->where('ciinfper_doc', $ci)->orWhere('ciinfper_doc', $ci);
            })
            ->first();

        if (!$integrante) {
            return ['pertenece' => false, 'es_director' => false, 'funcion' => null];
        }

        $nombreFuncion = $integrante->funciones->nombre_funcion ?? '';
        $esDirector = str_contains(mb_strtolower($nombreFuncion), 'director');

        return [
            'pertenece'   => true,
            'es_director' => $esDirector,
            'funcion'     => $nombreFuncion,
        ];
    }

    private function sincronizarMatrices(int $informeId, Request $request): void
    {
        // 1. Seguimiento de actividades y presupuesto
        if ($request->has('actividades_seguimiento')) {
            $filas = json_decode((string) $request->input('actividades_seguimiento'), true);
            if (is_array($filas)) {
                Invi_informe_actividades_seguimiento::where('informe_id', $informeId)->delete();
                foreach ($filas as $f) {
                    if (empty($f['actividad_id']) && empty($f['descripcion_ejecucion'])) {
                        continue;
                    }
                    Invi_informe_actividades_seguimiento::create([
                        'informe_id'            => $informeId,
                        'actividad_id'          => $f['actividad_id'] ?? null,
                        'subactividad_id'       => $f['subactividad_id'] ?? null,
                        'horas_ejecutadas'      => $f['horas_ejecutadas'] ?? 0,
                        'porcentaje_avance'     => $f['porcentaje_avance'] ?? 0,
                        'presupuesto_ejecutado' => $f['presupuesto_ejecutado'] ?? 0,
                        'descripcion_ejecucion' => $f['descripcion_ejecucion'] ?? null,
                    ]);
                }
            }
        }

        // 2. Resumen semanal actividades docentes
        if ($request->has('actividades_docentes')) {
            $filas = json_decode((string) $request->input('actividades_docentes'), true);
            if (is_array($filas)) {
                Invi_informe_actividades_docentes::where('informe_id', $informeId)->delete();
                foreach ($filas as $f) {
                    if (empty($f['descripcion_actividad']) && empty($f['horas_semana'])) {
                        continue;
                    }
                    Invi_informe_actividades_docentes::create([
                        'informe_id'            => $informeId,
                        'ciinfper'              => $f['ciinfper'] ?? null,
                        'actividad_id'          => $f['actividad_id'] ?? null,
                        'numero_semana'         => $f['numero_semana'] ?? 1,
                        'horas_semana'          => $f['horas_semana'] ?? 0,
                        'descripcion_actividad' => $f['descripcion_actividad'] ?? null,
                    ]);
                }
            }
        }

        // 3. Asistencia de estudiantes
        if ($request->has('asistencia_estudiantes')) {
            $filas = json_decode((string) $request->input('asistencia_estudiantes'), true);
            if (is_array($filas)) {
                Invi_informe_asistencia_estudiantes::where('informe_id', $informeId)->delete();
                foreach ($filas as $f) {
                    if (empty($f['ciinfper'])) {
                        continue;
                    }
                    Invi_informe_asistencia_estudiantes::create([
                        'informe_id'            => $informeId,
                        'ciinfper'              => $f['ciinfper'],
                        'horas_cumplidas'       => $f['horas_cumplidas'] ?? 0,
                        'porcentaje_asistencia' => $f['porcentaje_asistencia'] ?? 0,
                        'observacion'           => $f['observacion'] ?? null,
                    ]);
                }
            }
        }

        // 4. Beneficiarios
        if ($request->has('beneficiarios')) {
            $filas = json_decode((string) $request->input('beneficiarios'), true);
            if (is_array($filas)) {
                Invi_informe_beneficiarios::where('informe_id', $informeId)->delete();
                foreach ($filas as $f) {
                    if (empty($f['nombres_apellidos']) && empty($f['cedula'])) {
                        continue;
                    }
                    Invi_informe_beneficiarios::create([
                        'informe_id'        => $informeId,
                        'cedula'            => $f['cedula'] ?? null,
                        'nombres_apellidos' => $f['nombres_apellidos'] ?? null,
                        'sexo'              => $f['sexo'] ?? null,
                        'edad'              => $f['edad'] ?? null,
                        'tiene_discapacidad'=> !empty($f['tiene_discapacidad']) ? 1 : 0,
                        'tipo_beneficiario' => $f['tipo_beneficiario'] ?? 'DIRECTO',
                        'comunidad_sector'  => $f['comunidad_sector'] ?? null,
                    ]);
                }
            }
        }

        // 5. Evidencias fotográficas (nuevos archivos subidos)
        if ($request->hasFile('evidencias_fotos')) {
            $descripciones = $request->input('evidencias_descripciones', []);
            $fechas = $request->input('evidencias_fechas', []);

            foreach ($request->file('evidencias_fotos') as $idx => $foto) {
                $path = $foto->store("vinculacion/evidencias/{$informeId}", 'public');
                Invi_informe_evidencias::create([
                    'informe_id'      => $informeId,
                    'ruta_archivo'    => $path,
                    'pie_foto'        => $descripciones[$idx] ?? 'Evidencia de ejecución',
                    'fecha_evidencia' => $fechas[$idx] ?? Carbon::now()->toDateString(),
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
            ->whereNotIn('tabla_origen', ['invi_proyectos', 'invi_informes'])
            ->pluck('tabla_origen')
            ->unique();

        if ($tablasMatriz->isNotEmpty()) {
            $total += $tablasMatriz->count();
            foreach ($tablasMatriz as $tabla) {
                if (DB::table($tabla)->where('informe_id', $informeId)->exists()) {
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
