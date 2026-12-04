<template>
  <div>
    <!-- SPINNER DE CARGA -->
    <div v-if="isLoading" class="flex flex-col items-center justify-center h-64 gap-4">
      <svg
        class="w-12 h-12 text-gray-200 animate-spin dark:text-gray-700 fill-green-600"
        viewBox="0 0 100 101"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <path
          d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z"
          fill="currentColor"
        />
        <path
          d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z"
          fill="currentFill"
        />
      </svg>
      <span class="text-sm font-medium text-gray-500 dark:text-gray-400">
        Cargando información del usuario y proyectos...
      </span>
    </div>

    <!-- CONTENIDO PRINCIPAL -->
    <div v-else>
      <!-- SECCIÓN SUPERIOR (Perfil) -->
      <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6 bg-white dark:bg-gray-900">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
          <div class="flex flex-col items-center w-full gap-6 xl:flex-row">
            <div class="w-20 h-20 overflow-hidden border border-gray-200 rounded-full dark:border-gray-800 shrink-0">
              <img :src="getPhotoUrl(PersonalInfo.CIInfPer)" alt="user" class="object-cover w-full h-full" />
            </div>
            <div class="order-3 xl:order-2">
              <h4 class="mb-2 text-lg font-semibold text-center text-gray-800 dark:text-white/90 xl:text-left">
                {{ PersonalInfo.NombInfPer }} {{ PersonalInfo.ApellInfPer }} {{ PersonalInfo.ApellMatInfPer }}
              </h4>
              <div class="flex flex-col items-center gap-1 text-center xl:flex-row xl:gap-3 xl:text-left">
                <p class="text-sm text-gray-500 dark:text-gray-400" v-if="UsuarioInfo.rolUsuario === 'D'">(Docente)</p>
                <p class="text-sm text-gray-500 dark:text-gray-400" v-else-if="UsuarioInfo.rolUsuario === 'A'">(Administrativo)</p>
                <p class="text-sm text-gray-500 dark:text-gray-400" v-else-if="UsuarioInfo.rolUsuario === 'TDO'">(Técnico Docente)</p>
                <p class="text-sm text-gray-500 dark:text-gray-400" v-else-if="UsuarioInfo.rolUsuario === 'T'">(Trabajador)</p>
                <div class="hidden h-3.5 w-px bg-gray-300 dark:bg-gray-700 xl:block"></div>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                  Seguimiento de Informes y Anexos
                </span>
              </div>
            </div>
          </div>

          <button
            type="button"
            @click="cargarProyectos"
            class="self-center xl:self-auto px-4 py-2 text-xs font-semibold text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200"
          >
            Sincronizar Estados
          </button>
        </div>
      </div>

      <!-- SECCIÓN INFERIOR (Proyectos de Vinculación e Informes) -->
      <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6 bg-white dark:bg-gray-900">
        <div class="w-full">
          <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-1">
            Informes y Anexos del Proyecto
          </h4>
          <p class="text-[12px] text-gray-500 italic mb-6">
            Solo el Director(a) del proyecto puede llenar informes, corregir observaciones, generar PDF aprobados y subir documentos firmados.
          </p>

          <!-- ESTADO VACÍO -->
          <div
            v-if="proyectos.length === 0"
            class="flex flex-col items-center justify-center py-10 px-4 bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl dark:bg-gray-800/50 dark:border-gray-700"
          >
            <h5 class="text-md font-medium text-gray-800 dark:text-white mb-1">Sin proyectos asignados</h5>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-md">
              Actualmente no te encuentras registrado en ningún proyecto de tipo VINCULACIÓN.
            </p>
          </div>

          <!-- TARJETAS DE PROYECTOS -->
          <div v-else class="space-y-6">
            <div
              v-for="proyecto in proyectos"
              :key="proyecto.proyect_id"
              class="p-6 transition-all duration-300 bg-white border border-gray-200 rounded-2xl shadow-sm dark:bg-gray-800 dark:border-gray-700"
            >
              <!-- Cabecera del Proyecto -->
              <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-700">
                <div>
                  <div class="flex items-center gap-2.5 flex-wrap mb-2">
                    <span class="inline-block px-3 py-1 text-xs font-bold text-green-800 bg-green-100 rounded-full dark:bg-green-900 dark:text-green-200">
                      Cód: {{ proyecto.proyect_cod }}
                    </span>
                    <span
                      v-if="esDirector(proyecto.funcion)"
                      class="inline-block px-3 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded-full dark:bg-blue-900 dark:text-blue-200"
                    >
                      Director(a) • Gestión Habilitada
                    </span>
                    <span
                      v-else
                      class="inline-block px-3 py-1 text-xs font-semibold text-amber-800 bg-amber-100 rounded-full dark:bg-amber-900 dark:text-amber-200"
                    >
                      Rol: {{ proyecto.funcion }} (Solo Lectura)
                    </span>
                  </div>

                  <h5 class="text-base font-bold leading-snug text-gray-900 dark:text-white">
                    {{ proyecto.proyect_titulo }}
                  </h5>
                </div>
              </div>

              <!-- Aviso si NO es Director -->
              <div
                v-if="!esDirector(proyecto.funcion)"
                class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 dark:bg-amber-950/40 dark:border-amber-800 dark:text-amber-300"
              >
                Tu función en este proyecto es <strong>{{ proyecto.funcion }}</strong>. Únicamente el <strong>Director(a)</strong> del proyecto tiene habilitada la opción para llenar informes, atender observaciones y subir PDF firmados.
              </div>

              <!-- Listado de Informes Habilitados para este Proyecto -->
              <div class="mt-5">
                <div class="flex items-center justify-between mb-3">
                  <h6 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Informes Habilitados y Entregas ({{ (proyecto.habilitaciones || []).length }})
                  </h6>
                </div>

                <div
                  v-if="!proyecto.habilitaciones || proyecto.habilitaciones.length === 0"
                  class="p-6 text-center rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-dashed border-gray-200 dark:border-gray-700"
                >
                  <p class="text-xs text-gray-500 dark:text-gray-400">
                    Aún no se han habilitado informes con fecha límite para este proyecto.
                  </p>
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                  <div
                    v-for="hab in proyecto.habilitaciones"
                    :key="hab.id_habilitacion"
                    class="flex flex-col justify-between p-4 rounded-xl border transition-all"
                    :class="
                      hab.estado === 'DEVUELTO_OBSERVACIONES'
                        ? 'border-amber-400 bg-amber-50/40 dark:border-amber-600 dark:bg-amber-950/20'
                        : 'border-gray-200 bg-gray-50/50 dark:border-gray-700 dark:bg-gray-900/50'
                    "
                  >
                    <div>
                      <!-- Código, Periodo y Badge de Estado -->
                      <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
                        <div class="flex items-center gap-2">
                          <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-green-600 text-white">
                            {{ hab.codigo_formato }}
                          </span>
                          <span v-if="hab.mes" class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                            {{ nombreMes(hab.mes) }} {{ hab.anio || '' }}
                          </span>
                        </div>

                        <span
                          class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                          :class="badgeEstado(hab.estado)"
                        >
                          {{ textoEstado(hab.estado) }}
                        </span>
                      </div>

                      <h6 class="text-sm font-bold text-gray-800 dark:text-white">
                        {{ hab.nombre_formato }}
                      </h6>

                      <!-- Barra de progreso de llenado -->
                      <div class="mt-2.5">
                        <div class="flex justify-between text-[11px] mb-1">
                          <span class="text-gray-500">Avance de llenado</span>
                          <span class="font-bold text-gray-800 dark:text-gray-200">{{ hab.porcentaje_llenado }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                          <div
                            class="h-full rounded-full transition-all"
                            :class="hab.porcentaje_llenado >= 100 ? 'bg-emerald-500' : 'bg-green-600'"
                            :style="{ width: `${Math.min(100, hab.porcentaje_llenado)}%` }"
                          ></div>
                        </div>
                      </div>

                      <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                        Fecha límite: <strong class="text-gray-700 dark:text-gray-200">{{ hab.fecha_limite }}</strong>
                      </p>

                      <!-- Indicaciones iniciales -->
                      <p
                        v-if="hab.indicaciones_habilitacion"
                        class="mt-2 text-[11px] text-gray-600 dark:text-gray-300 bg-white/80 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700"
                      >
                        <strong>Indicaciones:</strong> {{ hab.indicaciones_habilitacion }}
                      </p>

                      <!-- ALERTA EN TIEMPO REAL SI FUE DEVUELTO CON OBSERVACIONES -->
                      <div
                        v-if="hab.estado === 'DEVUELTO_OBSERVACIONES' && hab.observaciones_revision"
                        class="mt-3 p-3 rounded-xl bg-amber-100/90 border border-amber-300 text-amber-900 dark:bg-amber-950/60 dark:border-amber-700 dark:text-amber-200"
                      >
                        <p class="text-xs font-bold flex items-center gap-1.5">
                          <span>⚠ Observaciones de Revisión (Debe corregir):</span>
                        </p>
                        <p class="text-xs mt-1 whitespace-pre-line">
                          {{ hab.observaciones_revision }}
                        </p>
                      </div>

                      <!-- Mensaje de Aprobación sin Observaciones -->
                      <div
                        v-if="hab.estado === 'LISTO_IMPRIMIR' || hab.estado === 'FIRMADO'"
                        class="mt-3 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300"
                      >
                        <strong>✓ Aprobado sin observaciones:</strong> Ya puedes descargar el PDF oficial, firmarlo y subir el documento escaneado.
                      </div>
                    </div>

                    <!-- BOTONES DE ACCIÓN (SOLO SI ES DIRECTOR) -->
                    <div
                      v-if="esDirector(proyecto.funcion)"
                      class="mt-4 pt-3 border-t border-gray-200/80 dark:border-gray-700 flex flex-wrap items-center gap-2"
                    >
                      <!-- 1. Botón Llenar o Corregir (si está HABILITADO o DEVUELTO_OBSERVACIONES) -->
                      <button
                        v-if="hab.puede_llenar"
                        type="button"
                        @click="abrirModalLlenado(hab)"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white transition-colors"
                        :class="
                          hab.estado === 'DEVUELTO_OBSERVACIONES'
                            ? 'bg-amber-600 hover:bg-amber-700'
                            : 'bg-green-600 hover:bg-green-700'
                        "
                      >
                        {{ hab.estado === 'DEVUELTO_OBSERVACIONES' ? 'Corregir Observaciones' : 'Llenar Informe' }}
                      </button>

                      <!-- 2. Botón Ver Contenido (si ya está entregado o cerrado) -->
                      <button
                        v-else
                        type="button"
                        @click="abrirModalLlenado(hab)"
                        class="px-3 py-2 rounded-xl text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600"
                      >
                        Ver Contenido
                      </button>

                      <!-- 3. Botón Generar PDF (SOLO si está LISTO_IMPRIMIR o FIRMADO) -->
                      <button
                        v-if="hab.puede_generar_pdf"
                        type="button"
                        :disabled="descargando[`pdf_${hab.id_habilitacion}`]"
                        @click="descargarPdfOficial(hab)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-red-700 bg-red-50 border border-red-200 hover:bg-red-100 disabled:opacity-50 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300"
                      >
                        {{ descargando[`pdf_${hab.id_habilitacion}`] ? 'Generando PDF...' : 'Generar PDF Oficial' }}
                      </button>

                      <!-- 4. Botón Subir PDF Firmado (SOLO si está LISTO_IMPRIMIR o FIRMADO) -->
                      <button
                        v-if="hab.puede_subir_firmado"
                        type="button"
                        @click="abrirModalSubirFirmado(hab)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:border-indigo-800 dark:text-indigo-300"
                      >
                        {{ hab.tiene_pdf_firmado ? 'Actualizar PDF Firmado' : 'Subir PDF Firmado' }}
                      </button>

                      <!-- 5. Descargar PDF Firmado ya subido -->
                      <button
                        v-if="hab.tiene_pdf_firmado"
                        type="button"
                        @click="descargarPdfFirmado(hab)"
                        class="inline-flex items-center gap-1 px-2.5 py-2 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300"
                      >
                        Ver Firmado ✓
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: FORMULARIO DINÁMICO DE LLENADO DEL INFORME                   -->
    <!-- ===================================================================== -->
    <Modal v-if="modalLlenadoAbierto" @close="modalLlenadoAbierto = false">
      <template #body>
        <div
          v-if="formularioData"
          class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
        >
          <!-- Cabecera Modal -->
          <div class="flex items-start justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
            <div>
              <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-green-600 text-white">
                  {{ formularioData.habilitacion.plantilla?.codigo_formato }}
                </span>
                <span
                  class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                  :class="badgeEstado(formularioData.habilitacion.estado)"
                >
                  {{ textoEstado(formularioData.habilitacion.estado) }}
                </span>
              </div>
              <h3 class="text-base font-bold text-gray-800 dark:text-white mt-1.5">
                {{ formularioData.habilitacion.plantilla?.nombre_formato }}
              </h3>
              <p class="text-xs text-gray-500">
                Fecha límite de entrega: <strong>{{ formatearFechaHora(formularioData.habilitacion.fecha_limite) }}</strong>
              </p>
            </div>

            <button
              type="button"
              @click="modalLlenadoAbierto = false"
              class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800"
            >
              ✕
            </button>
          </div>

          <!-- Alerta de Observaciones dentro del Formulario para corregir guiándose -->
          <div
            v-if="formularioData.habilitacion.estado === 'DEVUELTO_OBSERVACIONES' && formularioData.habilitacion.observaciones_revision"
            class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 dark:bg-amber-950/50 dark:border-amber-700 dark:text-amber-200"
          >
            <p class="text-xs font-bold">⚠ Observaciones que debes corregir antes de volver a entregar:</p>
            <p class="text-xs mt-1 whitespace-pre-line">{{ formularioData.habilitacion.observaciones_revision }}</p>
          </div>

          <!-- Pestañas del Formulario (Campos Generales + Matrices Operativas requeridas) -->
          <div class="flex flex-wrap gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
            <button
              type="button"
              @click="tabFormulario = 'campos'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'campos'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              1. Campos del Formato
            </button>

            <button
              v-if="requiereTabla('invi_informe_actividades_seguimiento')"
              type="button"
              @click="tabFormulario = 'actividades'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'actividades'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              Actividades Ejecutadas ({{ matricesForm.actividades_seguimiento.length }})
            </button>

            <button
              v-if="requiereTabla('invi_informe_actividades_docentes')"
              type="button"
              @click="tabFormulario = 'docentes'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'docentes'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              Actividades Docentes ({{ matricesForm.actividades_docentes.length }})
            </button>

            <button
              v-if="requiereTabla('invi_informe_asistencia_estudiantes')"
              type="button"
              @click="tabFormulario = 'estudiantes'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'estudiantes'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              Asistencia Estudiantes ({{ matricesForm.asistencia_estudiantes.length }})
            </button>

            <button
              v-if="requiereTabla('invi_informe_beneficiarios')"
              type="button"
              @click="tabFormulario = 'beneficiarios'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'beneficiarios'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              Beneficiarios ({{ matricesForm.beneficiarios.length }})
            </button>

            <button
              v-if="requiereTabla('invi_informe_evidencias')"
              type="button"
              @click="tabFormulario = 'evidencias'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'evidencias'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              Evidencias Fotográficas ({{ matricesForm.evidencias.length }})
            </button>
          </div>

          <!-- TAB 1: CAMPOS DINÁMICOS (SISTEMA Y MANUAL) -->
          <div v-show="tabFormulario === 'campos'" class="space-y-4">
            <div
              v-for="campo in formularioData.campos"
              :key="campo.id_campo_plantilla"
              class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/30"
            >
              <div class="flex items-center justify-between mb-1.5">
                <label class="text-xs font-bold text-gray-800 dark:text-gray-200">
                  {{ campo.etiqueta_campo }}
                  <span v-if="campo.tipo_origen === 'MANUAL' && campo.es_requerido" class="text-red-500">*</span>
                </label>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-gray-200/70 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                  {{ campo.tipo_origen === 'SISTEMA' ? 'Dato Automático' : 'Llenado Manual' }}
                </span>
              </div>

              <!-- Si es SISTEMA -->
              <template v-if="campo.tipo_origen === 'SISTEMA'">
                <p v-if="campo.columna_origen === '*'" class="text-xs text-indigo-600 dark:text-indigo-400">
                  Este bloque se alimenta automáticamente desde la pestaña correspondiente de este formulario.
                </p>
                <div
                  v-else
                  class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 whitespace-pre-line"
                >
                  {{ campo.valor_sistema || 'Sin dato previo en el proyecto' }}
                </div>
              </template>

              <!-- Si es MANUAL -->
              <template v-else>
                <input
                  v-if="['text', 'number', 'date'].includes(campo.tipo_dato_input)"
                  v-model="respuestasManuales[campo.id_campo_plantilla]"
                  :type="campo.tipo_dato_input"
                  :disabled="formularioData.solo_lectura"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                />
                <textarea
                  v-else
                  v-model="respuestasManuales[campo.id_campo_plantilla]"
                  rows="4"
                  :disabled="formularioData.solo_lectura"
                  placeholder="Escriba aquí el desarrollo de este apartado..."
                  class="w-full rounded-lg border border-gray-300 bg-white p-3 text-xs text-gray-800 disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                ></textarea>
              </template>
            </div>
          </div>

          <!-- TAB 2: ACTIVIDADES EJECUTADAS -->
          <div v-show="tabFormulario === 'actividades'" class="space-y-3">
            <div class="flex justify-between items-center">
              <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Registro de Actividades Ejecutadas</p>
              <button
                v-if="!formularioData.solo_lectura"
                type="button"
                @click="agregarFilaActividad"
                class="px-3 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold"
              >
                + Agregar Fila
              </button>
            </div>

            <div
              v-for="(fila, idx) in matricesForm.actividades_seguimiento"
              :key="idx"
              class="p-3 rounded-xl border border-gray-200 dark:border-gray-700 grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end"
            >
              <div class="md:col-span-4">
                <label class="block text-[11px] text-gray-500 mb-1">Actividad del Proyecto</label>
                <select
                  v-model="fila.actividad_id"
                  :disabled="formularioData.solo_lectura"
                  class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="">Seleccione actividad...</option>
                  <option
                    v-for="act in formularioData.catalogos_proyecto.actividades"
                    :key="act.actividad_id"
                    :value="act.actividad_id"
                  >
                    {{ act.act_nombre }}
                  </option>
                </select>
              </div>
              <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-1">Horas</label>
                <input
                  v-model="fila.horas_ejecutadas"
                  type="number"
                  step="0.5"
                  :disabled="formularioData.solo_lectura"
                  class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
              </div>
              <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-1">Avance (%)</label>
                <input
                  v-model="fila.porcentaje_avance"
                  type="number"
                  max="100"
                  :disabled="formularioData.solo_lectura"
                  class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
              </div>
              <div class="md:col-span-3">
                <label class="block text-[11px] text-gray-500 mb-1">Descripción / Logro</label>
                <input
                  v-model="fila.descripcion_ejecucion"
                  type="text"
                  :disabled="formularioData.solo_lectura"
                  class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
              </div>
              <div class="md:col-span-1 text-right">
                <button
                  v-if="!formularioData.solo_lectura"
                  type="button"
                  @click="matricesForm.actividades_seguimiento.splice(idx, 1)"
                  class="px-2 py-1.5 rounded bg-red-100 text-red-600 text-xs"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>

          <!-- TAB 3: BENEFICIARIOS -->
          <div v-show="tabFormulario === 'beneficiarios'" class="space-y-3">
            <div class="flex justify-between items-center">
              <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">Registro de Beneficiarios</p>
              <button
                v-if="!formularioData.solo_lectura"
                type="button"
                @click="agregarFilaBeneficiario"
                class="px-3 py-1.5 rounded-lg bg-green-600 text-white text-xs font-semibold"
              >
                + Agregar Beneficiario
              </button>
            </div>

            <div
              v-for="(ben, idx) in matricesForm.beneficiarios"
              :key="idx"
              class="p-3 rounded-xl border border-gray-200 dark:border-gray-700 grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end"
            >
              <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-1">Cédula</label>
                <input v-model="ben.cedula" type="text" :disabled="formularioData.solo_lectura" class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
              </div>
              <div class="md:col-span-4">
                <label class="block text-[11px] text-gray-500 mb-1">Nombres y Apellidos</label>
                <input v-model="ben.nombres_apellidos" type="text" :disabled="formularioData.solo_lectura" class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
              </div>
              <div class="md:col-span-2">
                <label class="block text-[11px] text-gray-500 mb-1">Sexo</label>
                <select v-model="ben.sexo" :disabled="formularioData.solo_lectura" class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                  <option value="M">Masculino</option>
                  <option value="F">Femenino</option>
                </select>
              </div>
              <div class="md:col-span-3">
                <label class="block text-[11px] text-gray-500 mb-1">Comunidad / Sector</label>
                <input v-model="ben.comunidad_sector" type="text" :disabled="formularioData.solo_lectura" class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
              </div>
              <div class="md:col-span-1 text-right">
                <button v-if="!formularioData.solo_lectura" type="button" @click="matricesForm.beneficiarios.splice(idx, 1)" class="px-2 py-1.5 rounded bg-red-100 text-red-600 text-xs">✕</button>
              </div>
            </div>
          </div>

          <!-- TAB 4: EVIDENCIAS FOTOGRÁFICAS -->
          <div v-show="tabFormulario === 'evidencias'" class="space-y-3">
            <div v-if="!formularioData.solo_lectura" class="p-3 rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                Seleccionar fotografías con fecha impresa (JPG/PNG)
              </label>
              <input type="file" multiple accept="image/*" @change="onSeleccionarFotos" class="text-xs" />
            </div>

            <div v-for="(ev, idx) in matricesForm.evidencias" :key="idx" class="p-3 rounded-xl border border-gray-200 dark:border-gray-700 flex items-center justify-between text-xs">
              <span>{{ ev.pie_foto }} ({{ ev.fecha_evidencia }})</span>
              <span class="text-emerald-600 font-semibold">Registrada</span>
            </div>
          </div>

          <!-- PIE DE MODAL: GUARDAR BORRADOR O ENTREGAR PARA REVISIÓN -->
          <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-end gap-2.5">
            <button
              type="button"
              @click="modalLlenadoAbierto = false"
              class="h-10 px-4 rounded-xl border border-gray-300 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300"
            >
              Cerrar
            </button>

            <template v-if="!formularioData.solo_lectura">
              <button
                type="button"
                :disabled="guardando"
                @click="enviarFormulario('BORRADOR')"
                class="h-10 px-4 rounded-xl bg-gray-800 text-white text-xs font-semibold hover:bg-gray-900 disabled:opacity-50"
              >
                {{ guardando ? 'Guardando...' : 'Guardar Avance (Borrador)' }}
              </button>

              <button
                type="button"
                :disabled="guardando"
                @click="enviarFormulario('ENTREGAR')"
                class="h-10 px-5 rounded-xl bg-green-600 text-white text-xs font-semibold hover:bg-green-700 disabled:opacity-50"
              >
                {{ guardando ? 'Enviando...' : 'Finalizar y Entregar para Revisión' }}
              </button>
            </template>
          </div>
        </div>
      </template>
    </Modal>

    <!-- ===================================================================== -->
    <!-- MODAL 2: SUBIR PDF FIRMADO (SOLO SI ESTÁ LISTO_IMPRIMIR / FIRMADO)    -->
    <!-- ===================================================================== -->
    <Modal v-if="modalSubirFirmadoAbierto" @close="modalSubirFirmadoAbierto = false">
      <template #body>
        <div class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
          <h3 class="text-base font-bold text-gray-800 dark:text-white">
            Subir Informe en PDF Firmado
          </h3>
          <p class="text-xs text-gray-500 dark:text-gray-400">
            Sube el archivo PDF oficial de <strong>{{ habParaFirmar?.nombre_formato }}</strong> debidamente firmado por el Director(a) y responsables.
          </p>

          <form @submit.prevent="procesarSubidaFirmado" class="space-y-4">
            <div>
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                Archivo PDF Firmado (máx. 15 MB) <span class="text-red-500">*</span>
              </label>
              <input
                type="file"
                accept="application/pdf"
                required
                @change="onArchivoPdfSeleccionado"
                class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700"
              />
            </div>

            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
              <button
                type="button"
                @click="modalSubirFirmadoAbierto = false"
                class="h-9 px-4 rounded-lg border border-gray-300 text-xs font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="guardando || !archivoPdfFirmado"
                class="h-9 px-4 rounded-lg bg-indigo-600 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
              >
                {{ guardando ? 'Subiendo...' : 'Subir PDF Firmado' }}
              </button>
            </div>
          </form>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import API from "@/assets/js/services/axios";
import { getMe } from "@/store/auth";
import { useUsuario } from "@/composables/useUsuario";
import Modal from "@/components/Modal/Modal.vue";
import { mostraralertas2 } from "@/assets/js/function/funciones";

export default {
  components: {
    Modal,
  },
  data() {
    return {
      isLoading: true,
      idus: 0,
      baseUrl: "/vin",
      descargando: {},
      PersonalInfo: {},
      UsuarioInfo: {},
      proyectos: [],
      cargando: false,
      guardando: false,
      habilitaredit: false,
      intervaloTiempoReal: null,

      // Modal Llenado
      modalLlenadoAbierto: false,
      formularioData: null,
      tabFormulario: "campos",
      respuestasManuales: {},
      matricesForm: {
        actividades_seguimiento: [],
        actividades_docentes: [],
        asistencia_estudiantes: [],
        beneficiarios: [],
        evidencias: [],
      },
      fotosNuevas: [],

      // Modal Subir PDF Firmado
      modalSubirFirmadoAbierto: false,
      habParaFirmar: null,
      archivoPdfFirmado: null,

      meses: [
        "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
        "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre",
      ],
    };
  },
  watch: {
    getProyectosDetalles: {
      handler(val) {
        if (Array.isArray(val) && val.length > 0) {
          this.cargarProyectos();
        } else {
          this.proyectos = [];
          this.habilitaredit = false;
        }
      },
      immediate: true,
      deep: true,
    },
  },
  computed: {
    getProyectosDetalles() {
      return this.$store?.getters?.getProyectosDetalles || [];
    },
  },
  async mounted() {
    try {
      this.isLoading = true;
      const usuario = await getMe();
      this.PersonalInfo = usuario;
      this.UsuarioInfo = useUsuario();

      // Actualización en tiempo real cada 30 segundos para detectar observaciones o aprobaciones
      this.intervaloTiempoReal = setInterval(() => {
        if (!this.modalLlenadoAbierto && this.proyectos.length > 0) {
          this.refrescarHabilitacionesSilencioso();
        }
      }, 30000);
    } catch (error) {
      console.error("Error al cargar datos del usuario:", error);
    } finally {
      this.isLoading = false;
    }
  },
  beforeUnmount() {
    if (this.intervaloTiempoReal) {
      clearInterval(this.intervaloTiempoReal);
    }
  },
  methods: {
    async cargarProyectos() {
      const listaOriginal = this.getProyectosDetalles;
      if (!listaOriginal || listaOriginal.length === 0) {
        this.proyectos = [];
        this.habilitaredit = false;
        return;
      }

      this.cargando = true;
      try {
        const proyectosProcesados = await Promise.all(
          listaOriginal.map(async (proyecto) => {
            let estadoEdicion = 0;
            let habilitaciones = [];

            if (proyecto.id_convocatoria) {
              try {
                const resConv = await API.get(`${this.baseUrl}/invi_convocatoria/${proyecto.id_convocatoria}`);
                estadoEdicion = resConv.data?.data?.habilitar_edicion ?? 0;
              } catch (e) {
                console.warn(`Error convocatoria ${proyecto.id_convocatoria}`, e);
              }
            }

            try {
              const resHab = await API.get(`${this.baseUrl}/docente/proyectos/${proyecto.proyect_id}/habilitaciones`);
              habilitaciones = resHab.data?.habilitaciones || [];
            } catch (e) {
              console.warn(`Error habilitaciones proyecto ${proyecto.proyect_id}`, e);
            }

            return {
              ...proyecto,
              habilitar_edicion: Number(estadoEdicion),
              habilitaciones,
            };
          })
        );

        this.proyectos = proyectosProcesados;
        this.habilitaredit = proyectosProcesados.some((p) => p.habilitar_edicion === 1);
      } catch (error) {
        console.error("Error al cargar proyectos e informes:", error);
      } finally {
        this.cargando = false;
      }
    },

    async refrescarHabilitacionesSilencioso() {
      for (const proy of this.proyectos) {
        try {
          const resHab = await API.get(`${this.baseUrl}/docente/proyectos/${proy.proyect_id}/habilitaciones`);
          proy.habilitaciones = resHab.data?.habilitaciones || [];
        } catch (e) {
          // Silencioso en segundo plano
        }
      }
    },

    getPhotoUrl(ci) {
      return `${API.defaults.baseURL}/vin/getFotoDocente/${ci}`;
    },

    esDirector(funcion) {
      if (!funcion) return false;
      return funcion.toLowerCase().includes("director");
    },

    async abrirModalLlenado(hab) {
      try {
        const res = await API.get(`${this.baseUrl}/docente/habilitaciones/${hab.id_habilitacion}/formulario`);
        this.formularioData = res.data;
        this.tabFormulario = "campos";
        this.fotosNuevas = [];

        const mapaResp = {};
        (res.data.campos || []).forEach((c) => {
          if (c.tipo_origen === "MANUAL") {
            mapaResp[c.id_campo_plantilla] = c.valor_respuesta || "";
          }
        });
        this.respuestasManuales = mapaResp;

        const mat = res.data.matrices || {};
        this.matricesForm = {
          actividades_seguimiento: mat.actividades_seguimiento || [],
          actividades_docentes: mat.actividades_docentes || [],
          asistencia_estudiantes: mat.asistencia_estudiantes || [],
          beneficiarios: mat.beneficiarios || [],
          evidencias: mat.evidencias || [],
        };

        this.modalLlenadoAbierto = true;
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo abrir el formulario del informe.",
          "error"
        );
      }
    },

    requiereTabla(nombreTabla) {
      return (this.formularioData?.tablas_requeridas || []).includes(nombreTabla);
    },

    agregarFilaActividad() {
      this.matricesForm.actividades_seguimiento.push({
        actividad_id: "",
        horas_ejecutadas: 0,
        porcentaje_avance: 0,
        descripcion_ejecucion: "",
      });
    },

    agregarFilaBeneficiario() {
      this.matricesForm.beneficiarios.push({
        cedula: "",
        nombres_apellidos: "",
        sexo: "M",
        comunidad_sector: "",
      });
    },

    onSeleccionarFotos(e) {
      this.fotosNuevas = Array.from(e.target.files || []);
    },

    async enviarFormulario(accion) {
      this.guardando = true;
      try {
        const idHab = this.formularioData.habilitacion.id_habilitacion;
        const formData = new FormData();
        formData.append("accion", accion);

        Object.entries(this.respuestasManuales).forEach(([idCampo, valor]) => {
          formData.append(`respuestas_manuales[${idCampo}]`, valor ?? "");
        });

        formData.append("actividades_seguimiento", JSON.stringify(this.matricesForm.actividades_seguimiento));
        formData.append("actividades_docentes", JSON.stringify(this.matricesForm.actividades_docentes));
        formData.append("asistencia_estudiantes", JSON.stringify(this.matricesForm.asistencia_estudiantes));
        formData.append("beneficiarios", JSON.stringify(this.matricesForm.beneficiarios));

        this.fotosNuevas.forEach((file, idx) => {
          formData.append(`evidencias_fotos[${idx}]`, file);
          formData.append(`evidencias_descripciones[${idx}]`, file.name);
        });

        const res = await API.post(`${this.baseUrl}/docente/habilitaciones/${idHab}/guardar`, formData, {
          headers: { "Content-Type": "multipart/form-data" },
        });

        mostraralertas2(res.data?.mensaje || "Información guardada.", "success");
        this.modalLlenadoAbierto = false;
        await this.refrescarHabilitacionesSilencioso();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo guardar el informe.",
          "error"
        );
      } finally {
        this.guardando = false;
      }
    },

    async descargarPdfOficial(hab) {
      const key = `pdf_${hab.id_habilitacion}`;
      this.descargando[key] = true;
      try {
        const res = await API.get(`${this.baseUrl}/docente/habilitaciones/${hab.id_habilitacion}/generar-pdf`, {
          responseType: "blob",
        });

        const url = window.URL.createObjectURL(new Blob([res.data], { type: "application/pdf" }));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `${hab.codigo_formato}_INFORME.pdf`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      } catch (error) {
        mostraralertas2(
          "Solo se puede generar el PDF cuando el informe está aprobado sin observaciones.",
          "error"
        );
      } finally {
        this.descargando[key] = false;
      }
    },

    abrirModalSubirFirmado(hab) {
      this.habParaFirmar = hab;
      this.archivoPdfFirmado = null;
      this.modalSubirFirmadoAbierto = true;
    },

    onArchivoPdfSeleccionado(e) {
      this.archivoPdfFirmado = e.target.files?.[0] || null;
    },

    async procesarSubidaFirmado() {
      if (!this.archivoPdfFirmado || !this.habParaFirmar) return;
      this.guardando = true;
      try {
        const formData = new FormData();
        formData.append("archivo_pdf", this.archivoPdfFirmado);

        const res = await API.post(
          `${this.baseUrl}/docente/habilitaciones/${this.habParaFirmar.id_habilitacion}/subir-firmado`,
          formData,
          { headers: { "Content-Type": "multipart/form-data" } }
        );

        mostraralertas2(res.data?.mensaje || "PDF firmado subido correctamente.", "success");
        this.modalSubirFirmadoAbierto = false;
        await this.refrescarHabilitacionesSilencioso();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "Error al subir el PDF firmado.",
          "error"
        );
      } finally {
        this.guardando = false;
      }
    },

    async descargarPdfFirmado(hab) {
      try {
        const res = await API.get(`${this.baseUrl}/docente/habilitaciones/${hab.id_habilitacion}/descargar-firmado`, {
          responseType: "blob",
        });
        const url = window.URL.createObjectURL(new Blob([res.data], { type: "application/pdf" }));
        window.open(url, "_blank");
      } catch (error) {
        mostraralertas2("No se pudo abrir el PDF firmado.", "error");
      }
    },

    textoEstado(estado) {
      const mapa = {
        HABILITADO: "Habilitado para llenar",
        ENTREGADO_REVISION: "Entregado para revisión",
        DEVUELTO_OBSERVACIONES: "Devuelto con observaciones",
        LISTO_IMPRIMIR: "Listo para imprimir y firmar",
        FIRMADO: "Aprobado y Firmado",
        NO_LLENADO: "No se ha llenado (Plazo vencido)",
      };
      return mapa[estado] || estado;
    },

    badgeEstado(estado) {
      const estilos = {
        HABILITADO: "bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300",
        ENTREGADO_REVISION: "bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300",
        DEVUELTO_OBSERVACIONES: "bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300",
        LISTO_IMPRIMIR: "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300",
        FIRMADO: "bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200",
        NO_LLENADO: "bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300",
      };
      return estilos[estado] || "bg-gray-100 text-gray-600";
    },

    nombreMes(num) {
      return this.meses[(Number(num) || 1) - 1] || `Mes ${num}`;
    },

    formatearFechaHora(fecha) {
      if (!fecha) return "No definida";
      return String(fecha).replace("T", " ").slice(0, 16);
    },
  },
};
</script>