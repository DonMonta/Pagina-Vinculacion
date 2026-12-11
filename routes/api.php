<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DirectorCarrerasController;
use App\Http\Controllers\PeiController;
use App\Http\Controllers\Subsistemas_peiController;
use App\Http\Controllers\Objetivos_peiController;
use App\Http\Controllers\PlandneController;
use App\Http\Controllers\Obj_pol_plandneController;
use App\Http\Controllers\Politicas_plandneController;
use App\Http\Controllers\Invi_proyectosController;
use App\Http\Controllers\InformacionPersonalController;
use App\Http\Controllers\InformacionPersonal_DController;
use App\Http\Controllers\Agenda_ODSController;
use App\Http\Controllers\ODSController;
use App\Http\Controllers\SeguiFormularioController;
use App\Http\Controllers\SeguiPreguntasController;
use App\Http\Controllers\SeguiTipoRespuestaController;
use App\Http\Controllers\Invi_dom_humaController;
use App\Http\Controllers\Invi_linea_investigaController;
use App\Http\Controllers\Invi_sub_linea_invesController;
use App\Http\Controllers\SubAreaUnescoController;
use App\Http\Controllers\Zona_planificacionController;
use App\Http\Controllers\PraempresaController;
use App\Http\Controllers\GraduadosController;
use App\Http\Controllers\PeriodoLectivoController;
use App\Http\Controllers\Invi_equipo_departController;
use App\Http\Controllers\Invi_equipo_rolesController;
use App\Http\Controllers\Invi_responsableController;
use App\Http\Controllers\Invi_convocatoriaController;
use App\Http\Controllers\Invi_tip_proyectController;
use App\Http\Controllers\Invi_tipos_normativasController;
use App\Http\Controllers\Invi_normativasController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\DepartamentoDetalleController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\PlantillaFormatoController;
use App\Http\Controllers\SeguimientoProyectosController;
use App\Http\Controllers\DocenteInformesController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('vin')->group(function () {
    Route::get('getFotoDocente/{ci}', [InformacionPersonal_DController::class, 'getFotografia']);
    Route::get('getFotoDocente3/{ci}', [InformacionPersonal_DController::class, 'getFotografia3']);
    Route::get('getFotoSinfondo/{ci}', [InformacionPersonal_DController::class, 'getSinfondoFotografia']);
    Route::get('getFoto/{ci}', [InformacionPersonalController::class, 'getFotografia']);
    Route::get('getFotoEmpresa/{ci}', [PraempresaController::class, 'getFotografia']);
    Route::get('getEquipoVinculacion', [Invi_equipo_departController::class, 'getEquipoVinculacion']);
    Route::get('getDirectorInfo', [Invi_equipo_departController::class, 'getDirectorInfo']);
    Route::get('getTeamInfo', [Invi_equipo_departController::class, 'getTeamInfo']);
    //Definición de endpoint para obtener información de los responsables de Vinculación
    Route::get('getResponsablesInfo', [Invi_responsableController::class, 'getResponsablesInfo']);
    //Definición de enndpoint para obtener a los directores de carreras
    Route::get('getDirectoresCarreras', [DirectorCarrerasController::class, 'getCarrerasDirectores']);
    //Definición de endpoint para obtener a los directores de proyectos vinculacion
    Route::get('getDirectoresProyectosVinculacion', [Invi_proyectosController::class, 'getDirectoresProyectosVinculacion']);
    //Definición de endpoint para obtener a los subdirectores de proyectos de vinculación
    Route::get('getSubdirectoresProyectosVinculacion', [Invi_proyectosController::class, 'getSubDireProyectosVinculacion']);
    //Definición de endpoint para obtener a los docentes de proyectos de vinculación
    Route::get('getDocentesProyectosVinculacion', [Invi_proyectosController::class, 'getDocentesProyectosVinculacion']);
    //Definición de endpoint para obtener a los estudiantes de proyectos de vinculación
    Route::get('getEstudiantesProyectosVinculacion', [Invi_proyectosController::class, 'getEstProyectosVinculacion']);
    //Definición de endpoint para obtener a los proyectos de vinculación
    Route::get('getProyectosVinculacionInfo', [Invi_proyectosController::class, 'getProyectosVinculacionInfo']);

    Route::post('login', [AuthController::class, 'login']);
    Route::post('2fa/webauthn/register-options', [AuthController::class, 'webauthnRegisterOptions']);
    Route::post('2fa/webauthn/register-verify', [AuthController::class, 'webauthnRegisterVerify']);
    Route::post('2fa/webauthn/login-options', [AuthController::class, 'webauthnLoginOptions']);
    Route::post('2fa/webauthn/login-verify', [AuthController::class, 'webauthnLoginVerify']);
    Route::post('2fa/totp/setup', [AuthController::class, 'totpSetup']);
    Route::post('2fa/totp/verify', [AuthController::class, 'totpVerify']);
    Route::middleware('auth:api,docente,estudiante')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('logout', [AuthController::class, 'logout'])->name('logout');
        Route::apiResource("directorescarr", DirectorCarrerasController::class);
        //Definición de endpoint para el recurso Pei, perimitiendo operaciones CRUD
        Route::apiResource("pei", PeiController::class);
        //Definición de la ruta endpoint para habilitar un pei
        Route::delete('habilitar_pei/{id}', [PeiController::class, 'habilitar']);
        //Definición de la ruta endpoint para deshabilitar un pei
        Route::delete('inhabilitar_pei/{id}', [PeiController::class, 'destroy']);
        //Definición de la ruta endpoint para subir un archivo
        Route::post('subir_archivo_pei', [PeiController::class, 'uploadArchivo']);
        //Definición de la ruta endpoint para eliminar un archivo
        Route::post('eliminar_archivo', [PeiController::class, 'deleteArchivo']);
        //Definición de la ruta endpoint para ver un archivo
        Route::get('ver-archivo-pei', [PeiController::class, 'verArchivoPei']);
        //Definición de la ruta endpoint para el recurso Subsistemas_pei, perimitiendo operaciones CRUD
        Route::apiResource("subsistemas_pei", Subsistemas_peiController::class);
        //Definición de la ruta endpoint para el recurso Objetivos_pei, perimitiendo operaciones CRUD
        Route::apiResource("objetivos_pei", Objetivos_peiController::class);
        Route::get('objetivos_por_pei/{id_pei}', [Objetivos_peiController::class, 'listarPorPei']);
        //Definición de la ruta endpoint para el recurso Plandne, perimitiendo operaciones CRUD
        Route::apiResource("plandne", PlandneController::class);
        //Definicio de endpoint para habilitar un plandne
        Route::delete('habilitar_plandne/{id}', [PlandneController::class, 'habilitar']);
        //Definición de endpoint para deshabilitar un plandne
        Route::delete('inhabilitar_plandne/{id}', [PlandneController::class, 'destroy']);

        //Definición de ruta endpoint para el recurso Obj_pol_plandne, perimitiendo operaciones CRUD
        Route::apiResource("obj_pol_plandne", Obj_pol_plandneController::class);
        //Definición de ruta endpoint para el recurso Politicas_plandne, perimitiendo operaciones CRUD
        Route::apiResource("politicas_plandne", Politicas_plandneController::class);
        //Definición de ruta endpoint para listar las politicas de un plandne
        Route::get('politicas_por_plandne/{id_pladne}', [Politicas_plandneController::class, 'listarPorPlandne']);
        //Definición de ruta endpoint para el recurso Invi_proyectos, perimitiendo operaciones CRUD
        Route::apiResource("invi_proyectos", Invi_proyectosController::class);
        //Definición de endpoint para obtener datos para el modal de edición de proyectos
        Route::get('getEdicionDatos/{id}', [Invi_proyectosController::class, 'getEdicionDatos']);
        //definción de ruta para el catalogo de integrantes
        Route::get('catalogos-integrantes', [Invi_proyectosController::class, 'catalogos']);
        Route::put('actualizar-integrante/{id}', [Invi_proyectosController::class, 'actualizarIntegrante']);
        //Definición de la ruta para buscar integrantes
        Route::get('buscar-integrantes', [Invi_proyectosController::class, 'buscarIntegrante']);
        //Definición de la ruta para inhabilitar un integrante
        Route::post('inhabilitar-integrante', [Invi_proyectosController::class, 'inhabilitar']);
        //Definición de la ruta para reemplazar un integrante
        Route::post('reemplazar-integrante', [Invi_proyectosController::class, 'reemplazarIntegrante']);
        //Definicion para obtener foto del estudiante

        //Definicion para obtener la foto del docente
        //Definición de ruta para subir un archivo
        Route::post('subir_archivo_anexo', [Invi_proyectosController::class, 'uploadArchivo']);
        //Definición de ruta para obtener los anexos de un proyecto
        Route::get('ver-evidencia-proyecto/{codigoProyecto}/{filename}', [Invi_proyectosController::class, 'verEvidenciaProyecto']);
        //Definición de ruta para obtener los anexos de integrantes de un proyecto
        Route::get('ver-anexo-integrante/{ci}/{filename}', [Invi_proyectosController::class, 'verAnexoIntegrante']);
        //Definición de ruta para obtener los anexos baja de integrantes  de un proyecto
        Route::get('ver-anexo-bajas-integrante/{ci}/{filename}', [Invi_proyectosController::class, 'verAnexoBajasIntegrante']);
        //Definición de ruta para subir un archivo
        Route::post('subir_archivo_anexo_darbaja', [Invi_proyectosController::class, 'uploadArchivoDarBaja']);
        //Definición de endpoint para guardar/reemplazar un integrante (modo nuevo o reemplazo)
        Route::post('integrantes/guardar', [Invi_proyectosController::class, 'guardarCambios']);
        //Definición de endpoint para obtener las estadísticas de proyectos y integrantes
        Route::get('dashboard/stats', [Invi_proyectosController::class, 'getStats']);
        Route::post('proyectos/{id}/aprobar', [Invi_proyectosController::class, 'aprobarProyecto']);
        Route::get('proyectos/{id}/certificado-aprobacion', [Invi_proyectosController::class, 'getDatosCertificadoAprobacion']);
         //Definición de endpoint para generar un reporte de participantes en formato CACES
        Route::get('proyectos/{id}/exportar-caces', [Invi_proyectosController::class, 'exportarParticipantesCACES']);
        Route::get('proyectos/exportar-caces-general', [Invi_proyectosController::class, 'exportarParticipantesCACESGeneral']);
        Route::get('proyectos/exportar-caces-presupuesto', [Invi_proyectosController::class, 'exportarPresupuestoCACESGeneral']);
        Route::get('proyectos/exportar-caces-proyectos', [Invi_proyectosController::class, 'exportarProyectosCACES']);
        //Definición de endpoint para el recurso Agenda_ODS, perimitiendo operaciones CRUD
        Route::apiResource("agenda_ods", Agenda_ODSController::class);
         //Definición de ruta para obtener los anexos de una agenda ods
        Route::get('ver-agenda-ods', [Agenda_ODSController::class, 'verAnexo']);
        //Definición de endpoint para el recurso ODS, perimitiendo operaciones CRUD
        Route::apiResource("ods", ODSController::class);
        //Denificion de endpoint para habilitar e inhabilitar un Agenda ODS
        Route::delete('habilitar_agenda_ods/{id}', [Agenda_ODSController::class, 'habilitar']);
        Route::delete('inhabilitar_agenda_ods/{id}', [Agenda_ODSController::class, 'destroy']);
        Route::post('subir_archivo_agenda_ods', [Agenda_ODSController::class, 'uploadArchivo']);
        //Definición de la ruta endpoint para eliminar un archivo
        Route::post('eliminar_archivo_agenda_ods', [Agenda_ODSController::class, 'deleteArchivo']);
        //Definición de endpoint para el recurso SeguiFormulario, perimitiendo operaciones CRUD
        Route::apiResource("seguiformulario", SeguiFormularioController::class);
        //Definición de endpoint para obtener los formularios de graduados
        Route::get('getformGraduados', [SeguiFormularioController::class, 'getformGraduados']);
        //Definición de endpoint para habilitar e inhabilitar un formulario
        Route::delete('habilitar_formulario/{id}', [SeguiFormularioController::class, 'habilitar']);
        Route::delete('inhabilitar_formulario/{id}', [SeguiFormularioController::class, 'destroy']);
        //Definición de endpoint para el recurso SeguiPreguntas, perimitiendo operaciones CRUD
        Route::apiResource("seguipreguntas", SeguiPreguntasController::class);
        //Definción de endpoint para el recurso SeguiTipoRespuesta, perimitiendo operaciones CRUD
        Route::apiResource("seguitiporespuesta", SeguiTipoRespuestaController::class);
        //Definición de endpoint para obtener el formulario de inscripcion de catedra habilitado
        Route::get('getCatedraInscripcion', [SeguiFormularioController::class, 'getCatedraInscripcion']);
        //Definición de endpoint para obtener el formulario de evaluación de catedra habilitado
        Route::get('getCatedraEvaluacion', [SeguiFormularioController::class, 'getCatedraEvaluacion']);
        //Definición de endpoint para obtener el formulario de inscripcion de catedra habilitado
        Route::get('getFormularioInscripcion', [SeguiFormularioController::class, 'getFormularioInscripcion']);
        //Definición de endpoint para obtener el formulario de evaluación de catedra habilitado
        Route::get('getFormularioEvaluacion', [SeguiFormularioController::class, 'getFormularioEvaluacion']);
        //Definición de endpoint para guardar el formulario de inscripcion de catedra habilitado
        Route::post('guardarInscripcion', [SeguiFormularioController::class, 'guardarInscripcion']);
        //Definición de endpoint para guardar el formulario de evaluación de catedra habilitado
        Route::post('guardarEvaluacion', [SeguiFormularioController::class, 'guardarEvaluacion']);
        //Definición para obtener los estudiantes inscritos en un formulario
        Route::get('getEstudiantesInscritos/{idFormulario}', [SeguiFormularioController::class, 'getEstudiantesInscritos']);
        //Definición para obtener los estudiantes inscritos en un formulario
        Route::get('getEncuestadosGraduados/{idFormulario}', [SeguiFormularioController::class, 'getEncuestadosGraduados']);
        //Definición para obtener los detalles de respuestas de un estudiante
        Route::get('getDetalleRespuestasEstudiante/{idFormulario}/{cedula}', [SeguiFormularioController::class, 'getDetalleRespuestasEstudiante'])->middleware('throttle:10000,1');
        //Definición para obtener los detalles de respuestas de un graduado
        Route::get('getDetalleRespuestasGraduados/{idFormulario}/{cedula}', [SeguiFormularioController::class, 'getDetalleRespuestasGraduados'])->middleware('throttle:10000,1');
        //Definición de endpoint para obtener el promedio de un estudiante
        Route::get('getPromedioEstudiante/{cedula}', [SeguiFormularioController::class, 'getPromedioEstudiante']);
        //Definción del recurso Dominio Humano, perimitiendo operaciones CRUD
        Route::apiResource("invi_dom_huma", Invi_dom_humaController::class);
        //Definición del recurso Línea de Investigación, perimitiendo operaciones CRUD
        Route::apiResource("invi_linea_investiga", Invi_linea_investigaController::class);
        //Definición de endpoint para habilitar una línea de investigación
        Route::delete('habilitar_linea_investiga/{id}', [Invi_linea_investigaController::class, 'habilitar']);
        //Definición de endpoint para deshabilitar una línea de investigación
        Route::delete('inhabilitar_linea_investiga/{id}', [Invi_linea_investigaController::class, 'destroy']);
        //Definición de endpoint para obtener las facultades de una sede
        Route::get('getFacultades', [Invi_linea_investigaController::class, 'getFacultades']);
        //Definición de endpoint para obtener las carreras de una facultad
        Route::get('getCarreras/{idfacultad}', [Invi_sub_linea_invesController::class, 'getCarrerasPorFacultad']);
        //Definición de endpoint para obtener las sublineas de una línea de investigación
        Route::get('getSublineas/{id_lin_investiga}', [Invi_sub_linea_invesController::class, 'getSublineasPorLinea']);
        //Definición de recurso para las sublineas de una línea de investigación
        Route::apiResource("invi_sub_linea_inves", Invi_sub_linea_invesController::class);
        //Definición para obtener las Subareas de UNESCO
        Route::get('getSubareas', [SubAreaUnescoController::class, 'index']);
        //Definición de recurso para las zonas de planificación, perimitiendo operaciones CRUD
        Route::apiResource("zona_planificacion", Zona_planificacionController::class);
        //Definición de endpoint para obtener las provincias
        Route::get('getProvincias', [Zona_planificacionController::class, 'getProvincias']);
        //Definición de endpoint para obtener las provincias asignadas a una zona de planificación
        Route::get('getProvinciasPorZona/{id_zona_plan}', [Zona_planificacionController::class, 'getProvinciasPorZona']);
        //Definición de endpoint para guardar las provincias asignadas a una zona de planificación
        Route::post('guardarProvincias', [Zona_planificacionController::class, 'guardarProvincias']);
        //Definiciónd del recurso Empresa, perimitiendo operaciones CRUD
        Route::apiResource("empresa", PraempresaController::class);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo', [PraempresaController::class, 'uploadArchivo']);
        //Definición de endpoint para habilitar un empresa
        Route::delete('habilitar_empresa/{id}', [PraempresaController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un empresa
        Route::delete('inhabilitar_empresa/{id}', [PraempresaController::class, 'destroy']);
        //Definición de endpoint para buscar una empresa
        Route::get('buscar_empresa', [PraempresaController::class, 'buscarEmpresa']);
        //Definición de endpoint para obtener las estadísticas de graduados por periodo
        Route::get('getGraduadosPorPeriodo/{id_periodo}', [GraduadosController::class, 'getGraduadosPorPeriodo']);
        //Definición de endpoint para obtener las estadísticas de preguntas de un formulario
        Route::get('getEstadisticasPreguntas/{id_formulario}', [SeguiFormularioController::class, 'getEstadisticasPreguntas']);
        //Definción de enpoint para obtener los periodos lectivos
        Route::get('getPeriodosLectivos', [PeriodoLectivoController::class, 'index']);
        //Definición de recurso para el Equipo de Roles, perimitiendo operaciones CRUD
        Route::apiResource("invi_equipo_roles", Invi_equipo_rolesController::class);
        //Definición de endpoint para habilitar un Equipo de Roles
        Route::delete('habilitar_equipo_roles/{id}', [Invi_equipo_rolesController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Equipo de Roles
        Route::delete('inhabilitar_equipo_roles/{id}', [Invi_equipo_rolesController::class, 'destroy']);
        //Definición de recurso para el Equipo de Departamento, perimitiendo operaciones CRUD
        Route::apiResource("invi_equipo_depart", Invi_equipo_departController::class);
        //Definición de endpoint para habilitar un Equipo de Departamento
        Route::delete('habilitar_equipo_depart/{id}', [Invi_equipo_departController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Equipo de Departamento
        Route::delete('inhabilitar_equipo_depart/{id}', [Invi_equipo_departController::class, 'destroy']);
        //Definición de endpint para obtener a un docente por su cédula
        Route::get('getDocente/{cedula}', [InformacionPersonal_DController::class, 'getDocente']);
        Route::get('getalldoce/{cedula}', [InformacionPersonal_DController::class, 'getAllDocente']);
        //Definición de endpoint para obtener los roles vinculacion
        Route::get('getRolesVinculacion', [Invi_equipo_departController::class, 'getRolesVinculacion']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_quipovincu', [Invi_equipo_departController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener el archivo del equipo de investigación
        Route::get('ver-equipo-invest', [Invi_equipo_departController::class, 'verArchivoEquipo']);
        /**
         * Endpoints del controlador Invi_responsableController
         * Los endpoints aquí son de tipo: API Resource el cual permite la creación (post), 
         * lectura (get), actualización (put) y eliminación (delete) de recursos.
         * Y un endpoint de tipo delete que permite la habilitación (habilitar) y inhabilitación (inhabilitar) de registros.
         */
        Route::apiResource("invi_responsable", Invi_responsableController::class);
        //Definición de endpoint para habilitar un Responsible
        Route::delete('habilitar_responsable/{id}', [Invi_responsableController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Responsible
        Route::delete('inhabilitar_responsable/{id}', [Invi_responsableController::class, 'destroy']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_responsable', [Invi_responsableController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener los anexos de los responsables de investigación por facultad
        Route::get('ver-anexo-responsable', [Invi_responsableController::class, 'verArchivoResponsable']);
        //Definición de endpoint para obtener las facultades de Vinculación
        Route::get('getFacultadesVinculacion', [Invi_responsableController::class, 'getFacultadesVinculacion']);
        Route::get('getCarrerasFacultad/{idfacultad}', [DirectorCarrerasController::class, 'ObtCarrerasFacultad']);
        Route::get('obtnercarreraindv/{id}', [DirectorCarrerasController::class, 'obtnercarreraindv']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Convocatorias (Invi_convocatoriaController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas, gestión de estados (activación/desactivación)
         * y carga de archivos adjuntos al servidor.
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("invi_convocatoria", Invi_convocatoriaController::class);
        //Definición de endpoint para habilitar una convocatoria
        Route::delete('habilitar_convocatoria/{id}', [Invi_convocatoriaController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar una convocatoria
        Route::delete('inhabilitar_convocatoria/{id}', [Invi_convocatoriaController::class, 'destroy']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_convocatoria', [Invi_convocatoriaController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener los anexos de una convocatoria
        Route::get('ver-archivo-convocatoria', [Invi_convocatoriaController::class, 'verArchivoConvocatoria']);
        //Definición de endpoint para listar convocatorias
        Route::get('listar_convocatorias', [Invi_convocatoriaController::class, 'listconvocatoria']);
        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Tipos de Proyectos (Invi_tip_proyectController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas..
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update)
        Route::apiResource("invi_tipo_proyecto", Invi_tip_proyectController::class);
        Route::post('subir_pdf_proyecto', [Invi_proyectosController::class, 'uploadPDFProyectArchivo']);
        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Tipos de Normativas (Invi_tipos_normativasController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas..
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update)
        Route::apiResource("invi_tipos_normativas", Invi_tipos_normativasController::class);
        //Endpoint para habilitar un tipo de normativa
        Route::delete('habilitar_tipo_normativa/{id}', [Invi_tipos_normativasController::class, 'habilitar']);
        //Endpoint para inhabilitar un tipo de normativa
        Route::delete('inhabilitar_tipo_normativa/{id}', [Invi_tipos_normativasController::class, 'destroy']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Normativas (Invi_normativasController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas, un endpoint para habilitar, inhabilitar registros y subir archivos adjuntos.
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("invi_normativas", Invi_normativasController::class);
        //Endpoint para habilitar una normativa
        Route::delete('habilitar_normativa/{id}', [Invi_normativasController::class, 'habilitar']);
        //Endpoint para inhabilitar una normativa
        Route::delete('inhabilitar_normativa/{id}', [Invi_normativasController::class, 'destroy']);
        Route::post('subir_archivo_normativa', [Invi_normativasController::class, 'uploadArchivo']);
        Route::get('ver-archivo-normativa', [Invi_normativasController::class, 'verArchivoNormativa']);
        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Departamentos (DepartamentoController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de departamentos y para obtener
         * la información de un departamento específico.
         * 
         */
        //Definición de endpoint para obtener la lista de departamentos
        Route::get('listar_departamentos', [DepartamentoController::class, 'index']);
        /**
         * * --------------------------------------------------------------------------
         * Rutas de Gestión de Detalle de Departamentos (DepartamentoDetalleController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de detalle de departamentos específicos,
         * Incluye creacion, actualizacion y eliminacion del detalle de un depatamento específico
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("detalle_departamentos", DepartamentoDetalleController::class);
        Route::delete('elimi_detalle_departamentos/{id}', [DepartamentoDetalleController::class, 'destroy']);

        /**
         * ----------------------------------------------------------------------
         * Rutas de Gestión de Bitácora (BitacoraController)
         * ----------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de bitácoras y para obtener
         * la información de una bitácora específica.
         */
        //Definición de endpoint para obtener las acciones de la bitácora de investigación
        Route::get('bitacora-vinculacion/{identificador}', [BitacoraController::class, 'obtenerBitacoraVINCULACION']);
        //Endpoint para subir un archivo
       
        Route::get('getDirectoresIndProyectosVinculacion/{id}', [Invi_proyectosController::class, 'getDirectoresiNDProyectosVinculacion']);
        Route::get('getSubDirectoresIndProyectosVinculacion/{id}', [Invi_proyectosController::class, 'getSubDireIndProyectosVinculacion']);
        Route::get('getDocentesIndProyectosVinculacion/{id}', [Invi_proyectosController::class, 'getDocentesIndProyectosVinculacion']);
        Route::get('getEstudiantesIndProyectosVinculacion/{id}', [Invi_proyectosController::class, 'getEstIndvProyectosVinculacion']);
        Route::get('getResponsablesIndInfo/{id}', [Invi_responsableController::class, 'getResponsablesIndInfo']);
        Route::get('getdirectvin', [Invi_equipo_departController::class, 'getDirectorInfo']);

        /**
         * Plantillas
         */
        Route::get('plantillas-formatos', [PlantillaFormatoController::class, 'index']);
        Route::get('plantillas-formatos/catalogos', [PlantillaFormatoController::class, 'catalogos']);
        Route::get('plantillas-formatos/{id}', [PlantillaFormatoController::class, 'show']);
        Route::post('plantillas-formatos', [PlantillaFormatoController::class, 'store']);
        Route::put('plantillas-formatos/{id}', [PlantillaFormatoController::class, 'update']);
        Route::post('plantillas-formatos/{id}/asignar-proyectos', [PlantillaFormatoController::class, 'asignarProyectosConvocatoria']);

        Route::match(['put', 'post', 'delete'], 'inhabilitar_formato/{id}', [PlantillaFormatoController::class, 'inhabilitar']);
        Route::match(['put', 'post'], 'habilitar_formato/{id}', [PlantillaFormatoController::class, 'habilitar']);

        /**
         * Seguimiento
         */
        Route::get('seguimiento/catalogos', [SeguimientoProyectosController::class, 'catalogos']);
        Route::get('seguimiento/proyectos', [SeguimientoProyectosController::class, 'proyectosConAvance']);
        Route::post('seguimiento/habilitar-informe', [SeguimientoProyectosController::class, 'habilitarInforme']);
        Route::get('seguimiento/bandeja-revision', [SeguimientoProyectosController::class, 'bandejaRevision']);
        Route::get('seguimiento/informes/{idHabilitacion}', [SeguimientoProyectosController::class, 'detalleInforme']);
        Route::post('seguimiento/informes/{idHabilitacion}/revisar', [SeguimientoProyectosController::class, 'revisarInforme']);
        Route::delete('seguimiento/asignaciones/{idProyectoFormato}', [SeguimientoProyectosController::class, 'eliminarAsignacionFormato']);
        Route::delete('seguimiento/habilitaciones/{idHabilitacion}', [SeguimientoProyectosController::class, 'eliminarHabilitacion']);
        Route::get('seguimiento/informes/{idHabilitacion}/pdf-firmado', [SeguimientoProyectosController::class, 'verPdfFirmado']);
        /**
         * Informes
         */
        Route::get('docente/proyectos/{proyectId}/habilitaciones', [DocenteInformesController::class, 'informesPorProyecto']);
        Route::get('docente/habilitaciones/{idHabilitacion}/formulario', [DocenteInformesController::class, 'cargarFormulario']);
        Route::post('docente/habilitaciones/{idHabilitacion}/guardar', [DocenteInformesController::class, 'guardarLlenado']);
        Route::get('docente/habilitaciones/{idHabilitacion}/generar-pdf', [DocenteInformesController::class, 'generarPdfOficial']);
        Route::post('docente/habilitaciones/{idHabilitacion}/subir-firmado', [DocenteInformesController::class, 'subirPdfFirmado']);
        Route::get('docente/habilitaciones/{idHabilitacion}/descargar-firmado', [DocenteInformesController::class, 'descargarPdfFirmado']);
        Route::post('docente/habilitaciones/{idHabilitacion}/subactividades', [DocenteInformesController::class, 'crearSubactividad']);
        Route::get('docente/estudiantes/buscar', [DocenteInformesController::class, 'buscarEstudiantes']);
        Route::get('/vinculacion/evidencias/{id}/archivo', [DocenteInformesController::class, 'verArchivoEvidencia'])->name('vinculacion.evidencias.archivo');
    });
}); 

//Route::get('/',[AuthController::class,'unauthorized'])->name('login');
