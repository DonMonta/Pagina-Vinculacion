<?php

namespace App\Http\Controllers;

use App\Models\Invi_campos_plantilla;
use App\Models\Invi_convocatoria;
use App\Models\Invi_plantilla_formato;
use App\Models\Invi_proyectos;
use App\Models\Invi_proyectos_formatos;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PlantillaFormatoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
         $perPage = (int) $request->input('per_page', 10);
        $search = trim((string) $request->input('search_query', ''));
        $idConvocatoria = $request->input('id_convocatoria');
        $estado = $request->input('estado_aprobacion');

        $query = Invi_plantilla_formato::with(['convocatoria'])
            ->withCount([
                'invi_campos_plantilla as total_campos',
                'invi_campos_plantilla as campos_sistema_count' => function ($q) {
                    $q->where('tipo_origen', 'SISTEMA');
                },
                'invi_campos_plantilla as campos_manual_count' => function ($q) {
                    $q->where('tipo_origen', 'MANUAL');
                },
                'invi_proyectos_formatos as proyectos_asignados_count',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nombre_formato', 'LIKE', "%{$search}%")
                    ->orWhere('codigo_formato', 'LIKE', "%{$search}%")
                    ->orWhere('resolucion', 'LIKE', "%{$search}%")
                    ->orWhere('plantilla_blade', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($idConvocatoria)) {
            $query->where('id_convocatoria', $idConvocatoria);
        }

        if (!empty($estado)) {
            $query->where('estado_aprobacion', $estado);
        }

        $paginated = $query->orderByDesc('id_plantilla')->paginate($perPage);

        return response()->json([
            'data' => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
        ]);
    }
    /**
     * Catálogos para construir dinámicamente los campos en el frontend.
     */
    public function catalogos()
    {
        $convocatorias = Invi_convocatoria::orderByDesc('id_convocatoria')
        ->where('tipo_convocatoria', 'VINCULACIÓN')
        ->get();

        $tablasSistema = [
            'invi_proyectos' => [
                'label' => 'Cabecera del Proyecto (invi_proyectos)',
                'columnas' => [
                    'proyect_cod'                => 'Código del Proyecto',
                    'proyect_nombre'             => 'Nombre del Proyecto',
                    'proyect_titulo'             => 'Título del Proyecto (Español)',
                    'proyect_titulo_en'          => 'Título del Proyecto (Inglés)',
                    'proyect_tipo'               => 'Tipo de Proyecto',
                    'proyect_cobertura'          => 'Cobertura',
                    'proyect_antecedentes'       => 'Antecedentes',
                    'proyect_justificacion'      => 'Justificación',
                    'proyect_desc_situ_act'      => 'Descripción Situación Actual',
                    'proyect_diag_probl'         => 'Diagnóstico del Problema',
                    'proyect_contribucion_soci'  => 'Contribución a la Sociedad',
                    'proyec_ident_poblaobj'      => 'Identificación Población Objetivo',
                    'fechainicio'                => 'Fecha Inicio Planificada',
                    'fechafin'                   => 'Fecha Fin Planificada',
                    'fechainicio_real'           => 'Fecha Inicio Real',
                    'fechafin_real'              => 'Fecha Fin Real',
                    'proyect_duracion_mes'       => 'Duración en Meses',
                    'proyect_total_num_direct'   => 'Total Beneficiarios Directos Planificados',
                    'proyect_total_num_indirect' => 'Total Beneficiarios Indirectos Planificados',
                ],
            ],
            'invi_informes' => [
                'label' => 'Cabecera del Informe (invi_informes)',
                'columnas' => [
                    'tipo_informe'             => 'Tipo de Informe (MENSUAL / SEMESTRAL / FINAL)',
                    'parcial'                  => 'Mes o Parcial Reportado',
                    'porcentaje_avance_global' => 'Porcentaje de Avance Global (%)',
                    'estado'                   => 'Estado del Informe',
                    'fecha_presentacion'       => 'Fecha de Presentación',
                ],
            ],
            'invi_informe_actividades_seguimiento' => [
                'label' => 'Seguimiento de Actividades y Presupuesto (Matriz)',
                'columnas' => [
                    '*' => 'Matriz Completa de Actividades, Horas y Presupuesto Real',
                ],
            ],
            'invi_informe_actividades_docentes' => [
                'label' => 'Resumen Semanal Actividades Docentes (Matriz)',
                'columnas' => [
                    '*' => 'Matriz Semanal de Actividades y Horas por Docente',
                ],
            ],
            'invi_informe_asistencia_estudiantes' => [
                'label' => 'Asistencia y Evaluación de Estudiantes (Matriz)',
                'columnas' => [
                    '*' => 'Lista Completa de Asistencia y Horas de Estudiantes',
                ],
            ],
            'invi_informe_beneficiarios' => [
                'label' => 'Registro Desagregado de Beneficiarios (Matriz)',
                'columnas' => [
                    '*' => 'Matriz Completa de Beneficiarios (Sexo, Edad, Discapacidad, Territorio)',
                ],
            ],
            'invi_informe_evaluaciones_rubrica' => [
                'label' => 'Rúbricas de Evaluación Estudiantes / Beneficiarios (Matriz)',
                'columnas' => [
                    '*' => 'Matriz de Valoración (1 a 5) de Estudiantes y Entidad Beneficiaria',
                ],
            ],
            'invi_informe_evidencias' => [
                'label' => 'Anexo Fotográfico con Impronta (Galería)',
                'columnas' => [
                    '*' => 'Lista de Fotografías con Fecha Impresa y Pie de Foto',
                ],
            ],
        ];

        $presets = [
            [
                'codigo_formato'  => 'DIAGNOSTICO',
                'nombre_formato'  => 'Formato de Diagnóstico de Necesidades',
                'plantilla_blade' => 'pdf.anexos.diagnostico_necesidades',
                'campos' => [
                    ['etiqueta_campo' => 'Nombre del Proyecto', 'clave_campo' => 'proyect_nombre', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_nombre', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Diagnóstico del Problema', 'clave_campo' => 'diagnostico_problema', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_diag_probl', 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Fecha de Inicio del Diagnóstico', 'clave_campo' => 'fecha_inicio_diagnostico', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'date', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Sector o Comunidad Objetivo', 'clave_campo' => 'sector_comunidad', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Características Socioeconómicas', 'clave_campo' => 'caracteristicas_socioeconomicas', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Necesidades Sociales, Ambientales y Culturales', 'clave_campo' => 'identificacion_necesidades', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Actores Relevantes y Recursos Disponibles', 'clave_campo' => 'actores_recursos', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Métodos de Recolección de Datos', 'clave_campo' => 'metodos_recoleccion', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Priorización y Validación de Resultados', 'clave_campo' => 'analisis_resultados', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                ],
            ],
            [
                'codigo_formato'  => 'ANEXO-07',
                'nombre_formato'  => 'Anexo 7 - Informe Mensual de Seguimiento',
                'plantilla_blade' => 'pdf.anexos.anexo7_mensual',
                'campos' => [
                    ['etiqueta_campo' => 'Nombre del Proyecto', 'clave_campo' => 'proyect_nombre', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_nombre', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Mes / Parcial Reportado', 'clave_campo' => 'parcial_reportado', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informes', 'columna_origen' => 'parcial', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Matriz de Actividades Ejecutadas', 'clave_campo' => 'matriz_actividades', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_actividades_seguimiento', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Registro de Asistencia Estudiantes', 'clave_campo' => 'matriz_asistencia_estudiantes', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_asistencia_estudiantes', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Registro de Beneficiarios', 'clave_campo' => 'matriz_beneficiarios', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_beneficiarios', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Evidencias Fotográficas con Fecha', 'clave_campo' => 'galeria_evidencias', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_evidencias', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => '5. Resultados Obtenidos en el Mes', 'clave_campo' => 'resultados_obtenidos', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '6. Conclusiones', 'clave_campo' => 'conclusiones_mensuales', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '7. Observaciones Generales (Ejecución y Presupuesto)', 'clave_campo' => 'observaciones_generales', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 0],
                ],
            ],
            [
                'codigo_formato'  => 'ANEXO-11',
                'nombre_formato'  => 'Anexo 11 - Planificación y Registro de Eventos de Capacitación',
                'plantilla_blade' => 'pdf.anexos.anexo11_capacitacion',
                'campos' => [
                    ['etiqueta_campo' => 'Nombre del Proyecto', 'clave_campo' => 'proyect_nombre', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_nombre', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Lista de Participantes Capacitados', 'clave_campo' => 'lista_participantes', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_beneficiarios', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Planificación Capacitación N°', 'clave_campo' => 'numero_capacitacion', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Tema de Capacitación', 'clave_campo' => 'tema_capacitacion', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Objetivo General de la Capacitación', 'clave_campo' => 'objetivo_general_cap', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Capacitación Dirigida A', 'clave_campo' => 'capacitacion_dirigida', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Duración Estimada (Horas)', 'clave_campo' => 'duracion_capacitacion', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'number', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Contenidos, Recursos y Evaluación', 'clave_campo' => 'matriz_contenidos_cap', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                ],
            ],
            [
                'codigo_formato'  => 'ANEXO-08',
                'nombre_formato'  => 'Anexo 8 - Informe Semestral de Ejecución y Seguimiento',
                'plantilla_blade' => 'pdf.anexos.anexo8_semestral',
                'campos' => [
                    ['etiqueta_campo' => 'Nombre del Proyecto', 'clave_campo' => 'proyect_nombre', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_nombre', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Consolidado Semestral de Actividades', 'clave_campo' => 'matriz_actividades_semestral', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_actividades_seguimiento', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Resumen Semanal Actividades Docentes (17 Semanas)', 'clave_campo' => 'matriz_actividades_docentes', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_actividades_docentes', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Distributivo y Asistencia de Estudiantes', 'clave_campo' => 'matriz_asistencia_estudiantes', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_asistencia_estudiantes', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Registro Semestral de Beneficiarios', 'clave_campo' => 'matriz_beneficiarios', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_beneficiarios', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Articulación Investigación, Docencia y Sostenibilidad', 'clave_campo' => 'articulacion_docencia_inves', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Conclusiones de Impacto (Basado en Anexo 10)', 'clave_campo' => 'impacto_anexo10', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Evaluación Narrativa de Resultados por Objetivo', 'clave_campo' => 'evaluacion_resultados', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '7. Conclusiones y 8. Observaciones Generales', 'clave_campo' => 'conclusiones_observaciones', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                ],
            ],
            [
                'codigo_formato'  => 'ANEXO-10',
                'nombre_formato'  => 'Anexo 10 - Evaluación de Impacto del Proyecto',
                'plantilla_blade' => 'pdf.anexos.anexo10_impacto',
                'campos' => [
                    ['etiqueta_campo' => 'Nombre del Proyecto', 'clave_campo' => 'proyect_nombre', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_nombre', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Articulación con Asignaturas y Resultados de Aprendizaje (Sílabos)', 'clave_campo' => 'articulacion_silabos', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Cálculo de Población (N) y Muestra (n)', 'clave_campo' => 'calculo_muestra', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Tabulación y Análisis de Encuesta de Satisfacción', 'clave_campo' => 'analisis_encuesta_impacto', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Conclusiones y Recomendaciones de Impacto', 'clave_campo' => 'conclusiones_impacto', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                ],
            ],
            [
                'codigo_formato'  => 'ANEXO-09',
                'nombre_formato'  => 'Anexo 9 - Informe Final de Proyecto de Vinculación',
                'plantilla_blade' => 'pdf.anexos.anexo9_final',
                'campos' => [
                    ['etiqueta_campo' => 'Título del Proyecto (Español)', 'clave_campo' => 'proyect_titulo', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_titulo', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Título del Proyecto (Inglés)', 'clave_campo' => 'proyect_titulo_en', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_titulo_en', 'tipo_dato_input' => 'text', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Antecedentes', 'clave_campo' => 'proyect_antecedentes', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_antecedentes', 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Justificación', 'clave_campo' => 'proyect_justificacion', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_proyectos', 'columna_origen' => 'proyect_justificacion', 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Actividades Ejecutadas y Liquidación Presupuestaria', 'clave_campo' => 'matriz_actividades_final', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_actividades_seguimiento', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => 'Evaluación Rúbrica Estudiantes y Beneficiarios (Anexos 1 y 2)', 'clave_campo' => 'matriz_rubricas_evaluacion', 'tipo_origen' => 'SISTEMA', 'tabla_origen' => 'invi_informe_evaluaciones_rubrica', 'columna_origen' => '*', 'tipo_dato_input' => 'tabla_dinamica', 'es_requerido' => 1],
                    ['etiqueta_campo' => '1.1 Matriz de Verificación de Indicadores de Objetivos', 'clave_campo' => 'matriz_indicadores_objetivos', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '3.1 Situación Actual de los Beneficiarios', 'clave_campo' => 'situacion_actual_beneficiarios', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '5. Verificación de Impacto Generado e Indicadores', 'clave_campo' => 'verificacion_impacto_final', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                    ['etiqueta_campo' => '7. Recursos Entregables y 8. Conclusiones / Recomendaciones', 'clave_campo' => 'conclusiones_recomendaciones_final', 'tipo_origen' => 'MANUAL', 'tabla_origen' => null, 'columna_origen' => null, 'tipo_dato_input' => 'textarea', 'es_requerido' => 1],
                ],
            ],
        ];

        return response()->json([
            'convocatorias'  => $convocatorias,
            'tablas_sistema' => $tablasSistema,
            'presets'        => $presets,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_convocatoria'          => 'required|integer',
            'codigo_formato'           => 'required|string|max:50',
            'nombre_formato'           => 'required|string|max:200',
            'version'                  => 'required|string|max:30',
            'resolucion'               => 'nullable|string|max:150',
            'fecha_aprobacion'         => 'nullable|date',
            'estado_aprobacion'        => 'required|string|max:30',
            'plantilla_blade'          => 'required|string|max:200',
            'campos'                   => 'required|array|min:1',
            'campos.*.etiqueta_campo'  => 'required|string|max:200',
            'campos.*.clave_campo'     => 'required|string|max:100',
            'campos.*.tipo_origen'     => 'required|in:SISTEMA,MANUAL',
            'campos.*.tabla_origen'    => 'nullable|string|max:100',
            'campos.*.columna_origen'  => 'nullable|string|max:100',
            'campos.*.tipo_dato_input' => 'nullable|string|max:50',
            'campos.*.es_requerido'    => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Verifica los datos ingresados en el formulario.',
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = DB::transaction(function () use ($request) {
                $plantilla = Invi_plantilla_formato::create([
                    'id_convocatoria'   => $request->input('id_convocatoria'),
                    'codigo_formato'    => strtoupper(trim($request->input('codigo_formato'))),
                    'nombre_formato'    => trim($request->input('nombre_formato')),
                    'version'           => trim($request->input('version')),
                    'resolucion'        => $request->input('resolucion') ? trim($request->input('resolucion')) : null,
                    'fecha_aprobacion'  => $request->input('fecha_aprobacion'),
                    'estado_aprobacion' => $request->input('estado_aprobacion', 'APROBADO'),
                    'plantilla_blade'   => trim($request->input('plantilla_blade')),
                ]);

                $this->sincronizarCampos($plantilla->id_plantilla, $request->input('campos', []));

                $asignados = 0;
                if ($request->boolean('asignar_automaticamente') && $plantilla->estado_aprobacion === 'APROBADO') {
                    $asignados = $this->ejecutarAsignacionConvocatoria($plantilla);
                }

                return [
                    'plantilla' => $plantilla,
                    'asignados' => $asignados,
                ];
            });

            $msg = 'Plantilla/formato registrado correctamente.';
            if ($result['asignados'] > 0) {
                $msg .= " Se asignó automáticamente a {$result['asignados']} proyecto(s) aprobado(s).";
            }

            return response()->json([
                'error'   => false,
                'mensaje' => $msg,
                'data'    => $result['plantilla'],
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Error al guardar la plantilla: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $plantilla = Invi_plantilla_formato::with([
            'convocatoria',
            'invi_campos_plantilla' => function ($q) {
                $q->orderBy('orden');
            },
        ])->find($id);

        if (!$plantilla) {
            return response()->json(['error' => true, 'mensaje' => 'Plantilla no encontrada.'], 404);
        }

        return response()->json(['data' => $plantilla]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $plantilla = Invi_plantilla_formato::find($id);
        if (!$plantilla) {
            return response()->json(['error' => true, 'mensaje' => 'Plantilla no encontrada.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'id_convocatoria'          => 'required|integer',
            'codigo_formato'           => 'required|string|max:50',
            'nombre_formato'           => 'required|string|max:200',
            'version'                  => 'required|string|max:30',
            'resolucion'               => 'nullable|string|max:150',
            'fecha_aprobacion'         => 'nullable|date',
            'estado_aprobacion'        => 'required|string|max:30',
            'plantilla_blade'          => 'required|string|max:200',
            'campos'                   => 'required|array|min:1',
            'campos.*.etiqueta_campo'  => 'required|string|max:200',
            'campos.*.clave_campo'     => 'required|string|max:100',
            'campos.*.tipo_origen'     => 'required|in:SISTEMA,MANUAL',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Verifica los datos ingresados.',
                'errors'  => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $asignados = DB::transaction(function () use ($request, $plantilla) {
                $plantilla->update([
                    'id_convocatoria'   => $request->input('id_convocatoria'),
                    'codigo_formato'    => strtoupper(trim($request->input('codigo_formato'))),
                    'nombre_formato'    => trim($request->input('nombre_formato')),
                    'version'           => trim($request->input('version')),
                    'resolucion'        => $request->input('resolucion') ? trim($request->input('resolucion')) : null,
                    'fecha_aprobacion'  => $request->input('fecha_aprobacion'),
                    'estado_aprobacion' => $request->input('estado_aprobacion'),
                    'plantilla_blade'   => trim($request->input('plantilla_blade')),
                ]);

                $this->sincronizarCampos($plantilla->id_plantilla, $request->input('campos', []));

                if ($request->boolean('asignar_automaticamente') && $plantilla->estado_aprobacion === 'APROBADO') {
                    return $this->ejecutarAsignacionConvocatoria($plantilla);
                }

                return 0;
            });

            $msg = 'Plantilla actualizada correctamente.';
            if ($asignados > 0) {
                $msg .= " Además se asignó a {$asignados} proyecto(s) nuevo(s).";
            }

            return response()->json([
                'error'   => false,
                'mensaje' => $msg,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Error al actualizar la plantilla: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    /**
     * Asigna manualmente la plantilla a todos los proyectos aprobados de su convocatoria.
     */
    public function asignarProyectosConvocatoria($id)
    {
        $plantilla = Invi_plantilla_formato::find($id);
        if (!$plantilla) {
            return response()->json(['error' => true, 'mensaje' => 'Plantilla no encontrada.'], 404);
        }

        if ($plantilla->estado_aprobacion !== 'APROBADO') {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Solo puedes asignar a proyectos los formatos que se encuentren habilitados/aprobados.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $nuevos = $this->ejecutarAsignacionConvocatoria($plantilla);

        return response()->json([
            'error'   => false,
            'mensaje' => $nuevos > 0
                ? "Formato asignado exitosamente a {$nuevos} proyecto(s) aprobado(s) de la convocatoria."
                : 'Todos los proyectos aprobados de esta convocatoria ya tenían asignado este formato.',
            'asignados' => $nuevos,
        ]);
    }

    /**
     * Deshabilita una plantilla/formato.
     */
    public function inhabilitar($id)
    {
        $plantilla = Invi_plantilla_formato::find($id);
        if (!$plantilla) {
            return response()->json(['error' => true, 'mensaje' => 'Formato no encontrado.'], 404);
        }

        $plantilla->update(['estado_aprobacion' => 'INACTIVO']);

        return response()->json([
            'error'   => false,
            'mensaje' => 'El formato ha sido deshabilitado correctamente.',
        ]);
    }

    /**
     * Habilita nuevamente una plantilla/formato.
     */
    public function habilitar($id)
    {
        $plantilla = Invi_plantilla_formato::find($id);
        if (!$plantilla) {
            return response()->json(['error' => true, 'mensaje' => 'Formato no encontrado.'], 404);
        }

        $plantilla->update(['estado_aprobacion' => 'APROBADO']);

        return response()->json([
            'error'   => false,
            'mensaje' => 'El formato ha sido habilitado correctamente.',
        ]);
    }

    // =========================================================================
    // MÉTODOS INTERNOS DE SOPORTE
    // =========================================================================

    private function sincronizarCampos(int $idPlantilla, array $campos): void
    {
        $idsConservados = [];

        foreach (array_values($campos) as $index => $campo) {
            $tipoOrigen = strtoupper($campo['tipo_origen']);
            $clave = Str::slug(trim($campo['clave_campo']), '_');

            $payload = [
                'id_plantilla'    => $idPlantilla,
                'etiqueta_campo'  => trim($campo['etiqueta_campo']),
                'clave_campo'     => $clave,
                'tipo_origen'     => $tipoOrigen,
                'tabla_origen'    => $tipoOrigen === 'SISTEMA' ? ($campo['tabla_origen'] ?? null) : null,
                'columna_origen'  => $tipoOrigen === 'SISTEMA' ? ($campo['columna_origen'] ?? '*') : null,
                'tipo_dato_input' => $campo['tipo_dato_input'] ?? ($tipoOrigen === 'SISTEMA' ? 'readonly' : 'textarea'),
                'es_requerido'    => !empty($campo['es_requerido']) ? 1 : 0,
                'orden'           => $index + 1,
            ];

            if (!empty($campo['id_campo_plantilla'])) {
                $existente = Invi_campos_plantilla::where('id_plantilla', $idPlantilla)
                    ->where('id_campo_plantilla', $campo['id_campo_plantilla'])
                    ->first();

                if ($existente) {
                    $existente->update($payload);
                    $idsConservados[] = $existente->id_campo_plantilla;
                    continue;
                }
            }

            $nuevo = Invi_campos_plantilla::create($payload);
            $idsConservados[] = $nuevo->id_campo_plantilla;
        }

        // Eliminar campos quitados en la edición (solo si aún no tienen respuestas guardadas)
        Invi_campos_plantilla::where('id_plantilla', $idPlantilla)
            ->whereNotIn('id_campo_plantilla', $idsConservados)
            ->doesntHave('respuestas_manuales_formato')
            ->delete();
    }

    private function ejecutarAsignacionConvocatoria(Invi_plantilla_formato $plantilla): int
    {
        // Filtra proyectos aprobados o en ejecución de la convocatoria
        $proyectosAprobados = Invi_proyectos::where('id_convocatoria', $plantilla->id_convocatoria)
            ->where('proyect_aprobado', 1)
            //->whereIn(DB::raw('UPPER(proyect_aprobado)'), ['APROBADO', 'EN EJECUCIÓN', 'EN EJECUCION', 'ACTIVO', 1])
            ->pluck('proyect_id');

        $nuevosAsignados = 0;

        foreach ($proyectosAprobados as $proyectId) {
            $registro = Invi_proyectos_formatos::firstOrCreate(
                [
                    'proyect_id'   => $proyectId,
                    'id_plantilla' => $plantilla->id_plantilla,
                ],
                [
                    'estado_llenado' => 'PENDIENTE',
                ]
            );

            if ($registro->wasRecentlyCreated) {
                $nuevosAsignados++;
            }
        }

        return $nuevosAsignados;
    }
    
}
