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

      <!-- SECCIÓN INFERIOR (Proyectos e Informes) -->
      <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6 bg-white dark:bg-gray-900">
        <div class="w-full">
          <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-1">
            Informes y Anexos del Proyecto
          </h4>
          <p class="text-[12px] text-gray-500 italic mb-5">
            Solo el Director(a) del proyecto puede llenar informes, corregir observaciones, generar PDF aprobados y subir documentos firmados.
          </p>

          <!-- BARRA DE FILTROS POR ESTADO, PERÍODO, MES Y MIS INFORMES ASIGNADOS -->
          <div
            v-if="proyectos.length > 0"
            class="p-4 mb-6 rounded-2xl bg-gray-50/80 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 space-y-4"
          >
            <!-- Pestañas de Estado -->
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="filtroEstado = 'TODOS'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all"
                :class="
                  filtroEstado === 'TODOS'
                    ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-sm'
                    : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-300 dark:border-gray-700'
                "
              >
                <span>Todos</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-black/10 dark:bg-white/15">
                  {{ contadoresEstado.TODOS }}
                </span>
              </button>

              <button
                type="button"
                @click="filtroEstado = 'PENDIENTES'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all"
                :class="
                  filtroEstado === 'PENDIENTES'
                    ? 'bg-blue-600 text-white shadow-sm'
                    : 'bg-white text-blue-700 border border-blue-200 hover:bg-blue-50 dark:bg-gray-900 dark:text-blue-300 dark:border-blue-900'
                "
              >
                <span>Pendientes por llenar</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                  {{ contadoresEstado.PENDIENTES }}
                </span>
              </button>

              <button
                type="button"
                @click="filtroEstado = 'CORREGIR'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all"
                :class="
                  filtroEstado === 'CORREGIR'
                    ? 'bg-amber-600 text-white shadow-sm'
                    : 'bg-white text-amber-800 border border-amber-200 hover:bg-amber-50 dark:bg-gray-900 dark:text-amber-300 dark:border-amber-900'
                "
              >
                <span>Reenviados para corregir</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                  {{ contadoresEstado.CORREGIR }}
                </span>
              </button>

              <button
                type="button"
                @click="filtroEstado = 'REVISION'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all"
                :class="
                  filtroEstado === 'REVISION'
                    ? 'bg-indigo-600 text-white shadow-sm'
                    : 'bg-white text-indigo-700 border border-indigo-200 hover:bg-indigo-50 dark:bg-gray-900 dark:text-indigo-300 dark:border-indigo-900'
                "
              >
                <span>Pendientes de revisión</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">
                  {{ contadoresEstado.REVISION }}
                </span>
              </button>

              <button
                type="button"
                @click="filtroEstado = 'LISTOS'"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all"
                :class="
                  filtroEstado === 'LISTOS'
                    ? 'bg-emerald-600 text-white shadow-sm'
                    : 'bg-white text-emerald-700 border border-emerald-200 hover:bg-emerald-50 dark:bg-gray-900 dark:text-emerald-300 dark:border-emerald-900'
                "
              >
                <span>Para imprimir y firmar</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                  {{ contadoresEstado.LISTOS }}
                </span>
              </button>
            </div>

            <!-- Selectores: Período Lectivo, Mes y Mis Informes Asignados -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-2 border-t border-gray-200/70 dark:border-gray-700">
              <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                  Período Lectivo
                </label>
                <select
                  v-model="filtroPeriodo"
                  class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                >
                  <option value="">Todos los períodos</option>
                  <option
                    v-for="per in periodosLectivos"
                    :key="per.idper"
                    :value="per.idper"
                  >
                    {{ per.DescPerLec || per.descperlec || per.periodo || per.idper }}
                  </option>
                </select>
              </div>

              <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                  Mes del Informe
                </label>
                <select
                  v-model="filtroMes"
                  class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                >
                  <option value="">Todos los meses</option>
                  <option v-for="(mes, idx) in meses" :key="idx + 1" :value="idx + 1">
                    {{ mes }}
                  </option>
                </select>
              </div>

              <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                  Proyecto / Mis Informes Asignados
                </label>
                <select
                  v-model="filtroProyecto"
                  class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                >
                  <option value="">Todos mis proyectos ({{ proyectos.length }})</option>
                  <option
                    v-for="p in proyectos"
                    :key="p.proyect_id"
                    :value="p.proyect_id"
                  >
                    [{{ p.proyect_cod }}] {{ p.proyect_titulo }}
                  </option>
                </select>
              </div>

              <div class="lg:col-span-3 flex flex-wrap items-center justify-between lg:justify-end gap-2">
                <label class="inline-flex items-center gap-2 h-9 px-3 rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900 cursor-pointer select-none">
                  <input
                    v-model="filtroSoloDirector"
                    type="checkbox"
                    class="rounded text-green-600 focus:ring-green-500"
                  />
                  <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                    Solo asignados (Director/a)
                  </span>
                </label>

                <button
                  v-if="hayFiltrosActivos"
                  type="button"
                  @click="limpiarFiltros"
                  class="h-9 px-3 rounded-xl text-xs font-semibold text-red-600 bg-red-50 border border-red-200 hover:bg-red-100 dark:bg-red-950/40 dark:border-red-800 dark:text-red-300"
                >
                  Limpiar
                </button>
              </div>
            </div>
          </div>

          <div
            v-if="proyectos.length === 0"
            class="flex flex-col items-center justify-center py-10 px-4 bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl dark:bg-gray-800/50 dark:border-gray-700"
          >
            <h5 class="text-md font-medium text-gray-800 dark:text-white mb-1">Sin proyectos asignados</h5>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-md">
              Actualmente no te encuentras registrado en ningún proyecto de tipo VINCULACIÓN.
            </p>
          </div>

          <div
            v-else-if="proyectosFiltrados.length === 0"
            class="flex flex-col items-center justify-center py-10 px-4 bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl dark:bg-gray-800/50 dark:border-gray-700 space-y-2"
          >
            <h5 class="text-sm font-semibold text-gray-800 dark:text-white">
              No se encontraron informes con los filtros seleccionados
            </h5>
            <p class="text-xs text-gray-500 dark:text-gray-400 text-center max-w-md">
              Prueba cambiando el estado, período, mes o limpia los filtros activos para ver todos tus informes.
            </p>
            <button
              type="button"
              @click="limpiarFiltros"
              class="mt-1 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-green-600 hover:bg-green-700"
            >
              Limpiar Filtros
            </button>
          </div>

          <div v-else class="space-y-6">
            <div
              v-for="proyecto in proyectosFiltrados"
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

              <div
                v-if="!esDirector(proyecto.funcion)"
                class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 dark:bg-amber-950/40 dark:border-amber-800 dark:text-amber-300"
              >
                Tu función en este proyecto es <strong>{{ proyecto.funcion }}</strong>. Únicamente el <strong>Director(a)</strong> del proyecto tiene habilitada la opción para llenar informes, atender observaciones y subir PDF firmados.
              </div>

              <!-- Listado de Informes Habilitados -->
              <div class="mt-5">
                <h6 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
                  Informes Habilitados y Entregas ({{ proyecto.habilitacionesFiltradas.length }})
                </h6>

                <div
                  v-if="proyecto.habilitacionesFiltradas.length === 0"
                  class="p-6 text-center rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-dashed border-gray-200 dark:border-gray-700"
                >
                  <p class="text-xs text-gray-500 dark:text-gray-400">
                    Aún no se han habilitado informes con fecha límite para este proyecto.
                  </p>
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                  <div
                    v-for="hab in proyecto.habilitacionesFiltradas"
                    :key="hab.id_habilitacion"
                    class="flex flex-col justify-between p-4 rounded-xl border transition-all"
                    :class="
                      hab.estado === 'DEVUELTO_OBSERVACIONES'
                        ? 'border-amber-400 bg-amber-50/40 dark:border-amber-600 dark:bg-amber-950/20'
                        : 'border-gray-200 bg-gray-50/50 dark:border-gray-700 dark:bg-gray-900/50'
                    "
                  >
                    <div>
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

                      <p
                        v-if="hab.indicaciones_habilitacion"
                        class="mt-2 text-[11px] text-gray-600 dark:text-gray-300 bg-white/80 dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700"
                      >
                        <strong>Indicaciones:</strong> {{ hab.indicaciones_habilitacion }}
                      </p>

                      <div
                        v-if="hab.estado === 'DEVUELTO_OBSERVACIONES' && hab.observaciones_revision"
                        class="mt-3 p-3 rounded-xl bg-amber-100/90 border border-amber-300 text-amber-900 dark:bg-amber-950/60 dark:border-amber-700 dark:text-amber-200"
                      >
                        <p class="text-xs font-bold">⚠ Observaciones de Revisión (Debe corregir):</p>
                        <p class="text-xs mt-1 whitespace-pre-line">{{ hab.observaciones_revision }}</p>
                      </div>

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

                      <button
                        v-else
                        type="button"
                        @click="abrirModalLlenado(hab)"
                        class="px-3 py-2 rounded-xl text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600"
                      >
                        Ver Contenido
                      </button>

                      <button
                        v-if="hab.puede_generar_pdf"
                        type="button"
                        :disabled="descargando[`pdf_${hab.id_habilitacion}`]"
                        @click="descargarPdfOficial(hab)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-red-700 bg-red-50 border border-red-200 hover:bg-red-100 disabled:opacity-50 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300"
                      >
                        {{ descargando[`pdf_${hab.id_habilitacion}`] ? 'Generando PDF...' : 'Generar PDF Oficial' }}
                      </button>

                      <button
                        v-if="hab.puede_subir_firmado"
                        type="button"
                        @click="abrirModalSubirFirmado(hab)"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:border-indigo-800 dark:text-indigo-300"
                      >
                        {{ hab.tiene_pdf_firmado ? 'Actualizar PDF Firmado' : 'Subir PDF Firmado' }}
                      </button>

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
          class="relative w-full max-w-6xl max-h-[92vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-5"
        >
          <!-- Cabecera Modal -->
          <div class="flex items-start justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-green-600 text-white">
                  {{ formularioData.habilitacion.plantilla?.codigo_formato }}
                </span>
                <span
                  class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                  :class="badgeEstado(formularioData.habilitacion.estado)"
                >
                  {{ textoEstado(formularioData.habilitacion.estado) }}
                </span>
                <span class="px-2.5 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300 text-xs font-semibold">
                  Programa: {{ formularioData.catalogos_proyecto?.programa_nombre }}
                </span>
              </div>
              <h3 class="text-base font-bold text-gray-800 dark:text-white mt-1.5">
                {{ formularioData.habilitacion.plantilla?.nombre_formato }}
              </h3>
              <p class="text-xs text-gray-500">
                Director(a): <strong>{{ formularioData.catalogos_proyecto?.director_nombre }}</strong> |
                Fecha límite: <strong>{{ formatearFechaHora(formularioData.habilitacion.fecha_limite) }}</strong>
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

          <!-- Alerta de Observaciones -->
          <div
            v-if="formularioData.habilitacion.estado === 'DEVUELTO_OBSERVACIONES' && formularioData.habilitacion.observaciones_revision"
            class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 dark:bg-amber-950/50 dark:border-amber-700 dark:text-amber-200"
          >
            <p class="text-xs font-bold">⚠ Observaciones que debes corregir antes de volver a entregar:</p>
            <p class="text-xs mt-1 whitespace-pre-line">{{ formularioData.habilitacion.observaciones_revision }}</p>
          </div>

          <!-- Pestañas -->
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
              type="button"
              @click="tabFormulario = 'actividades'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'actividades'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              2. Componentes, Actividades y Subactividades ({{ matricesForm.actividades_seguimiento.length }})
            </button>

            <button
              type="button"
              @click="tabFormulario = 'participantes'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'participantes'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              3. Docentes y Estudiantes ({{ docentesSeleccionadosCount + matricesForm.asistencia_estudiantes.length }})
            </button>

            <button
              type="button"
              @click="tabFormulario = 'beneficiarios'"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold',
                tabFormulario === 'beneficiarios'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
              ]"
            >
              4. Beneficiarios ({{ matricesForm.beneficiarios.length }})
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
              5. Evidencias Fotográficas ({{ matricesForm.evidencias.length + fotosNuevas.length }})
            </button>
          </div>

          <!-- =============================================================== -->
          <!-- TAB 1: CAMPOS DINÁMICOS                                         -->
          <!-- =============================================================== -->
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

              <template v-if="campo.tipo_origen === 'SISTEMA'">
                <p v-if="campo.columna_origen === '*'" class="text-xs text-indigo-600 dark:text-indigo-400">
                  Este bloque se alimenta automáticamente desde las pestañas de matrices de este formulario.
                </p>
                <div
                  v-else
                  class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 whitespace-pre-line"
                >
                  {{ campo.valor_sistema || 'Sin dato previo en el proyecto' }}
                </div>
              </template>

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

          <!-- =============================================================== -->
          <!-- TAB 2: ACTIVIDADES Y SUBACTIVIDADES JERÁRQUICAS                 -->
          <!-- =============================================================== -->
          <div v-show="tabFormulario === 'actividades'" class="space-y-4">
            <!-- Barra superior: Filtro/Carga por Año + Botones Intuitivos -->
            <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
              <div class="flex flex-wrap items-center gap-2.5">
                <label class="text-xs font-bold text-gray-700 dark:text-gray-200">
                  Año del Proyecto:
                </label>
                <select
                  v-model="anioSeleccionado"
                  class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                >
                  <option value="">Todos los años ({{ formularioData.catalogos_proyecto.actividades.length }} act.)</option>
                  <option
                    v-for="anio in formularioData.catalogos_proyecto.anios_actividades"
                    :key="anio"
                    :value="anio"
                  >
                    {{ anio }}
                  </option>
                </select>

                <button
                  v-if="!formularioData.solo_lectura && actividadesFiltradasPorAnio.length > 0"
                  type="button"
                  @click="cargarActividadesPorAnio"
                  class="h-9 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm"
                >
                  Cargar Planificadas {{ anioSeleccionado ? `(${anioSeleccionado})` : '(Todas)' }}
                </button>
              </div>

              <div v-if="!formularioData.solo_lectura" class="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  @click="agregarFilaActividad('ACTIVIDAD')"
                  class="h-9 px-3.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-semibold"
                >
                  + Agregar Actividad
                </button>
                <button
                  type="button"
                  @click="agregarFilaActividad('SUBACTIVIDAD')"
                  class="h-9 px-3.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-indigo-300 dark:border-indigo-800 text-xs font-semibold"
                >
                  + Seleccionar Subactividad Existente
                </button>
                <button
                  type="button"
                  @click="abrirModalSubactividad(null, null, true)"
                  class="h-9 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold"
                >
                  + Crear Nueva Subactividad
                </button>
              </div>
            </div>

            <!-- Estado vacío -->
            <div
              v-if="matricesForm.actividades_seguimiento.length === 0"
              class="p-8 text-center rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 space-y-2"
            >
              <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                Aún no hay actividades o subactividades cargadas en este informe.
              </p>
              <p class="text-[11px] text-gray-500">
                Selecciona el año arriba y pulsa <strong>"Cargar Planificadas"</strong>, o usa <strong>"+ Agregar Actividad"</strong> / <strong>"+ Crear Nueva Subactividad"</strong>.
              </p>
            </div>

            <!-- LISTADO AGRUPADO JERÁRQUICAMENTE: COMPONENTE -> ACTIVIDAD PRINCIPAL -> SUBACTIVIDADES DEBAJO -->
            <div v-else class="space-y-5">
              <div
                v-for="(grupo, gIdx) in gruposPorComponente"
                :key="gIdx"
                class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-900 shadow-sm"
              >
                <!-- Cabecera del Componente / Objetivo -->
                <div class="px-4 py-3 bg-slate-100 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2">
                  <div class="text-xs text-gray-800 dark:text-gray-100">
                    <span class="px-2 py-0.5 rounded bg-slate-700 text-white font-bold text-[10px] uppercase mr-2">
                      Componente / Objetivo
                    </span>
                    <span class="font-semibold">{{ grupo.titulo }}</span>
                  </div>
                  <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                    {{ grupo.totalItems }} registro(s)
                  </span>
                </div>

                <!-- Bloques por Actividad dentro del Componente -->
                <div class="p-4 space-y-4">
                  <div
                    v-for="bloque in grupo.bloquesActividad"
                    :key="bloque.key"
                    class="space-y-2.5"
                  >
                    <!-- Cada ítem ordenado: Actividad Principal primero, Subactividades debajo -->
                    <div
                      v-for="item in bloque.items"
                      :key="item.idx"
                      class="p-4 rounded-xl border transition-all space-y-3"
                      :class="
                        item.fila.es_subactividad
                          ? 'ml-0 md:ml-10 border-l-4 border-l-indigo-500 border-gray-200 dark:border-gray-700 bg-indigo-50/20 dark:bg-indigo-950/15'
                          : 'border-l-4 border-l-green-600 border-gray-200 dark:border-gray-700 bg-gray-50/40 dark:bg-gray-800/30'
                      "
                    >
                      <!-- Barra superior de la fila -->
                      <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-gray-200/70 dark:border-gray-700">
                        <div class="flex items-center gap-2 flex-wrap">
                          <span
                            class="px-2.5 py-0.5 rounded-md font-bold text-[10px] uppercase tracking-wide"
                            :class="
                              item.fila.es_subactividad
                                ? 'bg-indigo-600 text-white'
                                : 'bg-green-600 text-white'
                            "
                          >
                            {{ item.fila.es_subactividad ? '↳ Subactividad' : 'Actividad Principal' }}
                          </span>

                          <span
                            v-if="obtenerActividadObj(item.fila.id_actividades)?.anio_actividad"
                            class="px-2 py-0.5 rounded bg-gray-200/80 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-[10px] font-semibold"
                          >
                            Año: {{ obtenerActividadObj(item.fila.id_actividades).anio_actividad }}
                          </span>

                          <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                            :class="badgeCumplimiento(item.fila.estado_cumplimiento)"
                          >
                            {{ item.fila.estado_cumplimiento.replace('_', ' ') }}
                          </span>
                        </div>

                        <div class="flex items-center gap-2">
                          <!-- Botón directo en la Actividad Principal para crear una Subactividad debajo de ella -->
                          <button
                            v-if="!item.fila.es_subactividad && item.fila.id_actividades && !formularioData.solo_lectura"
                            type="button"
                            @click="abrirModalSubactividad(item.fila.id_actividades, null, true)"
                            class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 dark:bg-indigo-950 dark:text-indigo-300 dark:border-indigo-800 text-xs font-semibold"
                          >
                            + Subactividad
                          </button>

                          <button
                            v-if="!formularioData.solo_lectura"
                            type="button"
                            @click="matricesForm.actividades_seguimiento.splice(item.idx, 1)"
                            class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-300 text-xs font-semibold"
                          >
                            Quitar
                          </button>
                        </div>
                      </div>

                      <!-- Selectores: Actividad Principal o (Actividad Padre + Subactividad) -->
                      <div v-if="!item.fila.es_subactividad">
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                          Actividad Planificada *
                        </label>
                        <select
                          v-model="item.fila.id_actividades"
                          @change="item.fila.id_subactividad = null"
                          :disabled="formularioData.solo_lectura"
                          class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                          <option value="">Seleccione actividad...</option>
                          <option
                            v-for="act in actividadesFiltradasPorAnio"
                            :key="act.id_actividades"
                            :value="act.id_actividades"
                          >
                            {{ act.nom_actividad || `Actividad #${act.id_actividades}` }} ({{ act.horas || 0 }}h)
                          </option>
                        </select>
                      </div>

                      <div v-else class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-6">
                          <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                            1. Actividad Padre *
                          </label>
                          <select
                            v-model="item.fila.id_actividades"
                            @change="item.fila.id_subactividad = null"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          >
                            <option value="">Seleccione actividad padre...</option>
                            <option
                              v-for="act in actividadesFiltradasPorAnio"
                              :key="act.id_actividades"
                              :value="act.id_actividades"
                            >
                              {{ act.nom_actividad || `Actividad #${act.id_actividades}` }} (Máx. {{ act.horas || 0 }}h)
                            </option>
                          </select>
                        </div>

                        <div class="md:col-span-6">
                          <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300">
                              2. Subactividad *
                            </label>
                            <button
                              v-if="!formularioData.solo_lectura"
                              type="button"
                              @click="abrirModalSubactividad(item.fila.id_actividades || null, item.fila, false)"
                              class="text-[11px] font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
                            >
                              + Crear Nueva Subactividad
                            </button>
                          </div>
                          <select
                            v-model="item.fila.id_subactividad"
                            :disabled="formularioData.solo_lectura || !item.fila.id_actividades"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          >
                            <option :value="null">Seleccione subactividad...</option>
                            <option
                              v-for="sub in obtenerSubactividadesDe(item.fila.id_actividades)"
                              :key="sub.id_subactividad"
                              :value="sub.id_subactividad"
                            >
                              {{ sub.nom_sub_actv }} ({{ sub.horas || 0 }}h)
                            </option>
                          </select>
                        </div>
                      </div>

                      <!-- Resumen de Tiempo Planificado -->
                      <div
                        v-if="item.fila.id_actividades && (!item.fila.es_subactividad || item.fila.id_subactividad)"
                        class="px-3 py-2 rounded-xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900 flex flex-wrap items-center justify-between gap-4 text-xs"
                      >
                        <span class="font-bold text-blue-800 dark:text-blue-300 uppercase text-[10px]">
                          Tiempo Planificado:
                        </span>
                        <div class="flex flex-wrap items-center gap-5 text-gray-800 dark:text-gray-200">
                          <span><strong>Desde:</strong> {{ obtenerPlanificado(item.fila).desde || 'S/F' }}</span>
                          <span><strong>Hasta:</strong> {{ obtenerPlanificado(item.fila).hasta || 'S/F' }}</span>
                          <span><strong>Horas:</strong> {{ obtenerPlanificado(item.fila).horas ?? 0 }} hrs</span>
                        </div>
                      </div>

                      <!-- Tiempo Real + Presupuesto Real -->
                      <div class="grid grid-cols-2 md:grid-cols-6 gap-2.5">
                        <div>
                          <label class="block text-[11px] text-gray-500 mb-1">Real Desde</label>
                          <input
                            v-model="item.fila.fecha_inicio_real"
                            type="date"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[11px] text-gray-500 mb-1">Real Hasta</label>
                          <input
                            v-model="item.fila.fecha_fin_real"
                            type="date"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[11px] text-gray-500 mb-1"># Horas Reales</label>
                          <input
                            v-model.number="item.fila.horas_ejecutadas"
                            type="number"
                            min="0"
                            step="1"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[11px] text-gray-500 mb-1">Real UTLVTE ($)</label>
                          <input
                            v-model.number="item.fila.presupuesto_real_utlvte"
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[11px] text-gray-500 mb-1">Real Benef. ($)</label>
                          <input
                            v-model.number="item.fila.presupuesto_real_beneficiario"
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Total Real USD</label>
                          <div class="h-9 flex items-center px-2.5 rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                            ${{ ((Number(item.fila.presupuesto_real_utlvte) || 0) + (Number(item.fila.presupuesto_real_beneficiario) || 0)).toFixed(2) }}
                          </div>
                        </div>
                      </div>

                      <!-- Cumplimiento y Observaciones -->
                      <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                        <div class="md:col-span-4">
                          <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                            Estado de Cumplimiento *
                          </label>
                          <select
                            v-model="item.fila.estado_cumplimiento"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-semibold dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          >
                            <option value="EN_PROCESO">EN PROCESO</option>
                            <option value="CONCLUIDA">CONCLUIDA</option>
                            <option value="NO_CONCLUIDA">NO CONCLUIDA</option>
                            <option value="REPROGRAMADA">REPROGRAMADA</option>
                          </select>
                        </div>

                        <div class="md:col-span-2">
                          <label class="block text-[11px] text-gray-500 mb-1">% Avance</label>
                          <input
                            v-model.number="item.fila.porcentaje_cumplimiento"
                            type="number"
                            min="0"
                            max="100"
                            :disabled="formularioData.solo_lectura"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>

                        <div class="md:col-span-6">
                          <label class="block text-[11px] text-gray-500 mb-1">Observaciones / Logro</label>
                          <input
                            v-model="item.fila.observaciones"
                            type="text"
                            :disabled="formularioData.solo_lectura"
                            placeholder="Detalle del cumplimiento..."
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- TAB 3: DOCENTES Y ESTUDIANTES PARTICIPANTES                     -->
          <!-- =============================================================== -->
          <div v-show="tabFormulario === 'participantes'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- COLUMNA IZQUIERDA (6 cols): DOCENTES DEL PROYECTO -->
            <div class="lg:col-span-6 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 space-y-3">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <h5 class="text-xs font-bold uppercase text-gray-800 dark:text-white">
                    Docentes Participantes del Proyecto
                  </h5>
                  <p class="text-[11px] text-gray-500">
                    Marca los docentes participantes. Si el formato detalla actividades semanales por docente, añade una o varias actividades/subactividades.
                  </p>
                </div>
                <button
                  v-if="!formularioData.solo_lectura"
                  type="button"
                  @click="seleccionarTodosDocentes"
                  class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-[11px] font-semibold hover:bg-blue-100 dark:bg-blue-950 dark:text-blue-300 shrink-0"
                >
                  Marcar Todos
                </button>
              </div>

              <div class="space-y-3 max-h-[32rem] overflow-y-auto pr-1">
                <div
                  v-for="doc in formularioData.catalogos_proyecto.docentes_proyecto"
                  :key="doc.ciinfper_doc"
                  class="p-3.5 rounded-xl border transition-colors space-y-3"
                  :class="
                    estaDocenteSeleccionado(doc.ciinfper_doc)
                      ? 'border-green-400 bg-green-50/30 dark:border-green-700 dark:bg-green-950/20'
                      : 'border-gray-200 dark:border-gray-700'
                  "
                >
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                      <input
                        type="checkbox"
                        :checked="estaDocenteSeleccionado(doc.ciinfper_doc)"
                        :disabled="formularioData.solo_lectura"
                        @change="toggleDocenteParticipante(doc)"
                        class="rounded text-green-600"
                      />
                      <div>
                        <p class="text-xs font-bold text-gray-800 dark:text-gray-200">
                          {{ doc.nombre_completo }}
                        </p>
                        <p class="text-[10px] text-gray-500">
                          CI: {{ doc.ciinfper_doc }} • {{ doc.nombre_funcion || 'Docente' }}
                        </p>
                      </div>
                    </label>

                    <button
                      v-if="estaDocenteSeleccionado(doc.ciinfper_doc) && !formularioData.solo_lectura"
                      type="button"
                      @click="agregarAsignacionDocente(doc.ciinfper_doc)"
                      class="px-2.5 py-1 rounded-lg bg-green-600 hover:bg-green-700 text-white text-[11px] font-semibold"
                    >
                      + Asignar Actividad / Subactividad
                    </button>
                  </div>

                  <div
                    v-if="estaDocenteSeleccionado(doc.ciinfper_doc) && obtenerAsignacionesDocente(doc.ciinfper_doc).length > 0"
                    class="pl-4 border-l-2 border-green-400 space-y-2.5"
                  >
                    <div
                      v-for="(asig, aIdx) in obtenerAsignacionesDocente(doc.ciinfper_doc)"
                      :key="aIdx"
                      class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 space-y-2"
                    >
                      <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase text-green-700 dark:text-green-400">
                          Asignación #{{ aIdx + 1 }}
                        </span>
                        <button
                          v-if="!formularioData.solo_lectura"
                          type="button"
                          @click="eliminarAsignacionDocente(doc.ciinfper_doc, aIdx)"
                          class="text-xs text-red-500 hover:text-red-700 font-semibold"
                        >
                          ✕ Quitar
                        </button>
                      </div>

                      <div>
                        <label class="block text-[10px] font-semibold text-gray-600 dark:text-gray-400 mb-0.5">
                          1. Actividad *
                        </label>
                        <select
                          v-model="asig.id_actividades"
                          @change="onCambioActividadDocente(asig)"
                          :disabled="formularioData.solo_lectura"
                          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                          <option :value="null">Seleccione actividad...</option>
                          <option
                            v-for="act in actividadesFiltradasPorAnio"
                            :key="act.id_actividades"
                            :value="act.id_actividades"
                          >
                            {{ act.nom_actividad }}
                          </option>
                        </select>
                      </div>

                      <div v-if="asig.id_actividades">
                        <div class="flex items-center justify-between mb-0.5">
                          <label class="block text-[10px] font-semibold text-gray-600 dark:text-gray-400">
                            2. Subactividad *
                          </label>
                          <button
                            v-if="!formularioData.solo_lectura"
                            type="button"
                            @click="abrirModalSubactividad(asig.id_actividades, asig, false)"
                            class="text-[10px] font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
                          >
                            + Crear Subactividad
                          </button>
                        </div>
                        <select
                          v-model="asig.id_subactividad"
                          @change="onCambioSubactividadDocente(asig)"
                          :disabled="formularioData.solo_lectura"
                          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        >
                          <option :value="null">Seleccione subactividad...</option>
                          <option
                            v-for="sub in obtenerSubactividadesDe(asig.id_actividades)"
                            :key="sub.id_subactividad"
                            :value="sub.id_subactividad"
                          >
                            {{ sub.nom_sub_actv }} ({{ sub.horas || 0 }}h)
                          </option>
                        </select>
                      </div>

                      <div v-if="asig.id_actividades" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                          <label class="block text-[10px] text-gray-500">Semana N° *</label>
                          <input
                            v-model.number="asig.numero_semana"
                            type="number"
                            min="1"
                            :disabled="formularioData.solo_lectura"
                            class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[10px] text-gray-500">Inicio *</label>
                          <input
                            v-model="asig.fecha_inicio"
                            type="date"
                            :disabled="formularioData.solo_lectura"
                            class="h-8 w-full rounded-lg border border-gray-300 bg-white px-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[10px] text-gray-500">Fin *</label>
                          <input
                            v-model="asig.fecha_fin"
                            type="date"
                            :disabled="formularioData.solo_lectura"
                            class="h-8 w-full rounded-lg border border-gray-300 bg-white px-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                        <div>
                          <label class="block text-[10px] text-gray-500">Horas *</label>
                          <input
                            v-model.number="asig.numero_horas"
                            type="number"
                            min="0"
                            :disabled="formularioData.solo_lectura"
                            class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                          />
                        </div>
                      </div>

                      <div v-if="asig.id_actividades">
                        <input
                          v-model="asig.observaciones"
                          type="text"
                          placeholder="Observaciones de ejecución del docente (opcional)..."
                          :disabled="formularioData.solo_lectura"
                          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- COLUMNA DERECHA (6 cols): ESTUDIANTES PARTICIPANTES -->
            <div class="lg:col-span-6 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 space-y-3">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h5 class="text-xs font-bold uppercase text-gray-800 dark:text-white">
                    Estudiantes Participantes y Asistencia
                  </h5>
                  <p class="text-[11px] text-gray-500">
                    Registra las horas asignadas, horas cumplidas, asistencia y estado de evaluación.
                  </p>
                </div>
                <button
                  v-if="!formularioData.solo_lectura && (formularioData.catalogos_proyecto.estudiantes_proyecto || []).length > 0"
                  type="button"
                  @click="precargarEstudiantesProyecto"
                  class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold hover:bg-emerald-100 dark:bg-emerald-950 dark:text-emerald-300 shrink-0"
                >
                  Cargar del Proyecto
                </button>
              </div>

              <div v-if="!formularioData.solo_lectura" class="relative">
                <input
                  v-model="busquedaEstudiante"
                  @input="onBuscarEstudiantesInput"
                  type="text"
                  placeholder="Buscar estudiante matriculado por cédula, apellidos o nombres..."
                  class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />

                <div
                  v-if="resultadosEstudiantes.length > 0"
                  class="mt-1.5 max-h-48 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-lg divide-y divide-gray-100 dark:divide-gray-800"
                >
                  <div
                    v-for="est in resultadosEstudiantes"
                    :key="est.CIInfPer"
                    class="p-2.5 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-800"
                  >
                    <div>
                      <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                        {{ est.ApellInfPer }} {{ est.ApellMatInfPer }} {{ est.NombInfPer }}
                      </p>
                      <p class="text-[10px] text-gray-500">
                        CI: {{ est.CIInfPer }} • {{ est.siglas }} - {{ est.NombCarr }} (Nivel {{ est.nivel }})
                      </p>
                    </div>
                    <button
                      type="button"
                      @click="agregarEstudianteParticipante(est)"
                      class="px-2.5 py-1 rounded-lg bg-green-600 text-white text-[11px] font-semibold hover:bg-green-700"
                    >
                      + Añadir
                    </button>
                  </div>
                </div>
              </div>

              <div class="space-y-3 max-h-[30rem] overflow-y-auto pr-1">
                <div
                  v-if="matricesForm.asistencia_estudiantes.length === 0"
                  class="p-4 text-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl"
                >
                  Aún no has añadido estudiantes participantes a este informe.
                </div>

                <div
                  v-for="(est, idx) in matricesForm.asistencia_estudiantes"
                  :key="est.CIInfPer"
                  class="p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/40 dark:bg-gray-800/30 space-y-2.5"
                >
                  <div class="flex items-start justify-between gap-2">
                    <div>
                      <p class="text-xs font-bold text-gray-800 dark:text-gray-200">
                        {{ idx + 1 }}. {{ est.nombre_completo || `${est.ApellInfPer || ''} ${est.ApellMatInfPer || ''} ${est.NombInfPer || ''}`.trim() || est.CIInfPer }}
                      </p>
                      <p class="text-[10px] text-gray-500">CI: {{ est.CIInfPer }}</p>
                    </div>

                    <button
                      v-if="!formularioData.solo_lectura"
                      type="button"
                      @click="matricesForm.asistencia_estudiantes.splice(idx, 1)"
                      class="px-2 py-0.5 rounded bg-red-100 text-red-600 text-xs font-semibold"
                    >
                      ✕ Quitar
                    </button>
                  </div>

                  <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                      <label class="block text-[10px] text-gray-500 mb-0.5">Hrs Asignadas</label>
                      <input
                        v-model.number="est.horas_asignadas"
                        type="number"
                        min="0"
                        :disabled="formularioData.solo_lectura"
                        class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      />
                    </div>
                    <div>
                      <label class="block text-[10px] text-gray-500 mb-0.5">Hrs Cumplidas</label>
                      <input
                        v-model.number="est.horas_cumplidas"
                        type="number"
                        min="0"
                        :disabled="formularioData.solo_lectura"
                        class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      />
                    </div>
                    <div>
                      <label class="block text-[10px] text-gray-500 mb-0.5">Fecha Registro</label>
                      <input
                        v-model="est.fecha_registro"
                        type="date"
                        :disabled="formularioData.solo_lectura"
                        class="h-8 w-full rounded-lg border border-gray-300 bg-white px-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      />
                    </div>
                    <div>
                      <label class="block text-[10px] text-gray-500 mb-0.5">Evaluación</label>
                      <select
                        v-model="est.estado_evaluacion"
                        :disabled="formularioData.solo_lectura"
                        class="h-8 w-full rounded-lg border border-gray-300 bg-white px-1.5 text-xs font-semibold dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      >
                        <option value="EN_PROCESO">EN PROCESO</option>
                        <option value="APRUEBA">APRUEBA</option>
                        <option value="REPRUEBA">REPRUEBA</option>
                      </select>
                    </div>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                    <label class="sm:col-span-4 flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                      <input
                        v-model="est.asistio_sesion"
                        type="checkbox"
                        :true-value="1"
                        :false-value="0"
                        :disabled="formularioData.solo_lectura"
                        class="rounded text-green-600"
                      />
                      <span>Asistió a sesión</span>
                    </label>
                    <div class="sm:col-span-8">
                      <input
                        v-model="est.observaciones"
                        type="text"
                        maxlength="255"
                        placeholder="Observaciones del estudiante..."
                        :disabled="formularioData.solo_lectura"
                        class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- TAB 4: BENEFICIARIOS                                            -->
          <!-- =============================================================== -->
          <div v-show="tabFormulario === 'beneficiarios'" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-2">
              <div>
                <p class="text-xs font-bold text-gray-800 dark:text-gray-200">
                  Registro de Beneficiarios Directos e Indirectos
                </p>
                <p class="text-[11px] text-gray-500">
                  Completa los datos demográficos, condición de discapacidad/movilidad y ubicación geográfica (Provincia, Cantón y Parroquia).
                </p>
              </div>
              <button
                v-if="!formularioData.solo_lectura"
                type="button"
                @click="agregarFilaBeneficiario"
                class="px-3.5 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-semibold"
              >
                + Agregar Beneficiario
              </button>
            </div>

            <div
              v-if="matricesForm.beneficiarios.length === 0"
              class="p-6 text-center rounded-xl border border-dashed border-gray-300 dark:border-gray-700 text-xs text-gray-500"
            >
              No hay beneficiarios registrados aún. Haz clic en "+ Agregar Beneficiario".
            </div>

            <div
              v-for="(ben, idx) in matricesForm.beneficiarios"
              :key="idx"
              class="p-4 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/40 dark:bg-gray-800/30 space-y-3"
            >
              <div class="flex items-center justify-between pb-2 border-b border-gray-200/70 dark:border-gray-700">
                <span class="text-xs font-bold text-green-700 dark:text-green-400">
                  Beneficiario #{{ idx + 1 }}
                </span>
                <button
                  v-if="!formularioData.solo_lectura"
                  type="button"
                  @click="matricesForm.beneficiarios.splice(idx, 1)"
                  class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold"
                >
                  ✕ Eliminar
                </button>
              </div>

              <!-- Fila 1 -->
              <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                <div class="md:col-span-2">
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Tipo *</label>
                  <select
                    v-model="ben.tipo_beneficiario"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option value="DIRECTO">DIRECTO</option>
                    <option value="INDIRECTO">INDIRECTO</option>
                  </select>
                </div>

                <div class="md:col-span-2">
                  <label class="block text-[11px] text-gray-500 mb-1">Cédula Identidad</label>
                  <input
                    v-model="ben.cedula_identidad"
                    type="text"
                    maxlength="20"
                    placeholder="0800000000"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>

                <div class="md:col-span-4">
                  <label class="block text-[11px] text-gray-500 mb-1">Nombres y Apellidos</label>
                  <input
                    v-model="ben.nombres_apellidos"
                    type="text"
                    placeholder="Nombre completo del beneficiario"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>

                <div class="md:col-span-2">
                  <label class="block text-[11px] text-gray-500 mb-1">Sexo</label>
                  <select
                    v-model="ben.sexo"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option value="MASCULINO">MASCULINO</option>
                    <option value="FEMENINO">FEMENINO</option>
                    <option value="OTRO">OTRO</option>
                    <option value="NO_APLICA">NO APLICA</option>
                  </select>
                </div>

                <div class="md:col-span-2">
                  <label class="block text-[11px] text-gray-500 mb-1">Edad</label>
                  <input
                    v-model.number="ben.edad"
                    type="number"
                    min="0"
                    max="120"
                    placeholder="Años"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
              </div>

              <!-- Fila 2 -->
              <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                <div class="md:col-span-3">
                  <label class="block text-[11px] text-gray-500 mb-1">Pueblo / Nacionalidad</label>
                  <select
                    v-model="ben.pueblo_nacionalidad"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option value="MESTIZO">MESTIZO</option>
                    <option value="AFROECUATORIANO">AFROECUATORIANO</option>
                    <option value="INDÍGENA">INDÍGENA</option>
                    <option value="MONTUBIO">MONTUBIO</option>
                    <option value="BLANCO">BLANCO</option>
                    <option value="OTRO">OTRO</option>
                  </select>
                </div>

                <div class="md:col-span-2 flex items-center h-9">
                  <label class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input
                      v-model="ben.tiene_discapacidad"
                      type="checkbox"
                      :true-value="1"
                      :false-value="0"
                      :disabled="formularioData.solo_lectura"
                      class="rounded text-green-600"
                    />
                    <span>Discapacidad</span>
                  </label>
                </div>

                <div class="md:col-span-3">
                  <label class="block text-[11px] text-gray-500 mb-1">Tipo / Grado Discapacidad</label>
                  <input
                    v-model="ben.tipo_grado_discapacidad"
                    type="text"
                    placeholder="Ej. Física 40%"
                    :disabled="formularioData.solo_lectura || !ben.tiene_discapacidad"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>

                <div class="md:col-span-2 flex items-center h-9">
                  <label class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input
                      v-model="ben.movilidad_humana"
                      type="checkbox"
                      :true-value="1"
                      :false-value="0"
                      :disabled="formularioData.solo_lectura"
                      class="rounded text-green-600"
                    />
                    <span>Movilidad Humana</span>
                  </label>
                </div>

                <div class="md:col-span-2">
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Cant. Personas</label>
                  <input
                    v-model.number="ben.cantidad_personas"
                    type="number"
                    min="1"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
              </div>

              <!-- Fila 3 -->
              <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                <div class="md:col-span-4">
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Provincia</label>
                  <select
                    v-model="ben.id_provincia"
                    @change="onCambioProvinciaBeneficiario(ben)"
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option :value="null">Seleccione provincia...</option>
                    <option
                      v-for="prov in formularioData.catalogos_proyecto.provincias"
                      :key="prov.id_provincia"
                      :value="prov.id_provincia"
                    >
                      {{ prov.detalle }}
                    </option>
                  </select>
                </div>

                <div class="md:col-span-4">
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Cantón</label>
                  <select
                    v-model="ben.id_canton"
                    @change="onCambioCantonBeneficiario(ben)"
                    :disabled="formularioData.solo_lectura || !ben.id_provincia"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option :value="null">Seleccione cantón...</option>
                    <option
                      v-for="cant in obtenerCantonesPorProvincia(ben.id_provincia)"
                      :key="cant.id_canton"
                      :value="cant.id_canton"
                    >
                      {{ cant.detalle }}
                    </option>
                  </select>
                </div>

                <div class="md:col-span-4">
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Parroquia</label>
                  <select
                    v-model="ben.idparroquia"
                    :disabled="formularioData.solo_lectura || !ben.id_canton"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  >
                    <option :value="null">Seleccione parroquia...</option>
                    <option
                      v-for="parr in obtenerParroquiasPorCanton(ben.id_canton)"
                      :key="parr.idparroquia"
                      :value="parr.idparroquia"
                    >
                      {{ parr.parroquia }}
                    </option>
                  </select>
                </div>
              </div>

              <!-- Fila 4 -->
              <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                <div class="md:col-span-5">
                  <label class="block text-[11px] text-gray-500 mb-1">Grupo / Comunidad / Entidad</label>
                  <input
                    v-model="ben.grupo_comunidad_entidad"
                    type="text"
                    placeholder="Ej. Barrio 15 de Marzo / Asociación..."
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>

                <div class="md:col-span-7">
                  <label class="block text-[11px] text-gray-500 mb-1">Beneficio Generado</label>
                  <input
                    v-model="ben.beneficio_generado"
                    type="text"
                    placeholder="Describa el beneficio recibido por la persona o comunidad..."
                    :disabled="formularioData.solo_lectura"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- TAB 5: EVIDENCIAS FOTOGRÁFICAS                                  -->
          <!-- =============================================================== -->
          <div v-show="tabFormulario === 'evidencias'" class="space-y-4">
            <div
              v-if="!formularioData.solo_lectura"
              class="p-4 rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30 space-y-2"
            >
              <label class="block text-xs font-bold text-gray-800 dark:text-gray-200">
                Adjuntar fotografías con fecha de impronta o documentos de respaldo (JPG, PNG, PDF)
              </label>
              <input
                type="file"
                multiple
                accept="image/*,application/pdf,.doc,.docx"
                @change="onSeleccionarFotos"
                class="w-full text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-green-600 file:text-white hover:file:bg-green-700"
              />
            </div>

            <!-- Archivos Nuevos por Subir -->
            <div v-if="fotosNuevas.length > 0" class="space-y-3">
              <p class="text-xs font-bold text-indigo-700 dark:text-indigo-400">
                Nuevas evidencias listas para guardar ({{ fotosNuevas.length }}):
              </p>

              <div
                v-for="(item, idx) in fotosNuevas"
                :key="idx"
                class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/30 dark:bg-indigo-950/20 space-y-2.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2.5">
                    <img
                      v-if="item.preview"
                      :src="item.preview"
                      alt="Vista previa"
                      class="w-12 h-12 object-cover rounded-lg border border-gray-300"
                    />
                    <div>
                      <p class="text-xs font-bold text-gray-800 dark:text-gray-200">{{ item.file.name }}</p>
                      <span class="text-[10px] px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 font-semibold">
                        Pendiente de guardar
                      </span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="quitarFotoNueva(idx)"
                    class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold"
                  >
                    ✕ Quitar
                  </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                  <div class="md:col-span-4">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                      Fecha y Hora Impronta *
                    </label>
                    <input
                      v-model="item.fecha_impronta_foto"
                      type="datetime-local"
                      required
                      class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                  </div>

                  <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                      Descripción / Pie de Foto
                    </label>
                    <input
                      v-model="item.descripcion_pie_foto"
                      type="text"
                      maxlength="255"
                      placeholder="Ej. Taller de capacitación con beneficiarios..."
                      class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                  </div>

                  <div class="md:col-span-3">
                    <label class="block text-[11px] text-gray-500 mb-1">Coordenadas (Lat, Lng)</label>
                    <div class="flex gap-1">
                      <input
                        v-model="item.coordenadas_lat_lng"
                        type="text"
                        maxlength="100"
                        placeholder="0.9681, -79.6517"
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                      />
                      <button
                        type="button"
                        @click="obtenerUbicacionEvidencia(item)"
                        title="Capturar ubicación GPS actual"
                        class="h-9 px-2.5 rounded-lg bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 text-xs font-semibold shrink-0"
                      >
                        GPS
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Evidencias ya Guardadas en Base de Datos -->
            <div v-if="matricesForm.evidencias.length > 0" class="space-y-2.5">
              <p class="text-xs font-bold text-gray-700 dark:text-gray-300">
                Evidencias registradas ({{ matricesForm.evidencias.length }}):
              </p>

              <div
                v-for="(ev, idx) in matricesForm.evidencias"
                :key="ev.id || idx"
                class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 space-y-2.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                      {{ ev.tipo_archivo || 'IMAGEN' }}
                    </span>
                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                      {{ ev.ruta_archivo?.split('/').pop() }}
                    </span>
                  </div>
                  <button
                    v-if="!formularioData.solo_lectura"
                    type="button"
                    @click="matricesForm.evidencias.splice(idx, 1)"
                    class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold"
                  >
                    ✕ Eliminar
                  </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
                  <div class="md:col-span-4">
                    <label class="block text-[11px] text-gray-500 mb-1">Fecha y Hora Impronta *</label>
                    <input
                      v-model="ev.fecha_impronta_local"
                      type="datetime-local"
                      :disabled="formularioData.solo_lectura"
                      class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                  </div>
                  <div class="md:col-span-5">
                    <label class="block text-[11px] text-gray-500 mb-1">Descripción / Pie de Foto</label>
                    <input
                      v-model="ev.descripcion_pie_foto"
                      type="text"
                      maxlength="255"
                      :disabled="formularioData.solo_lectura"
                      class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                  </div>
                  <div class="md:col-span-3">
                    <label class="block text-[11px] text-gray-500 mb-1">Coordenadas (Lat, Lng)</label>
                    <input
                      v-model="ev.coordenadas_lat_lng"
                      type="text"
                      maxlength="100"
                      :disabled="formularioData.solo_lectura"
                      class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs disabled:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- PIE DE MODAL -->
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
    <!-- MODAL 2: CREAR NUEVA SUBACTIVIDAD                                     -->
    <!-- ===================================================================== -->
    <Modal v-if="modalSubactividadAbierto" @close="modalSubactividadAbierto = false">
      <template #body>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-gray-800 dark:text-white">
              Crear Nueva Subactividad
            </h3>
            <button
              type="button"
              @click="modalSubactividadAbierto = false"
              class="text-gray-400 hover:text-gray-600 text-sm"
            >
              ✕
            </button>
          </div>

          <form @submit.prevent="guardarNuevaSubactividad" class="space-y-3.5">
            <div>
              <label class="block text-xs font-bold text-gray-700 dark:text-gray-200 mb-1">
                1. Seleccione la Actividad Principal <span class="text-red-500">*</span>
              </label>
              <select
                v-model="formSubactividad.id_actividades"
                @change="onSeleccionarActividadPadreModal"
                required
                class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
              >
                <option :value="null">-- Seleccione una actividad del proyecto --</option>
                <option
                  v-for="act in actividadesFiltradasPorAnio"
                  :key="act.id_actividades"
                  :value="act.id_actividades"
                >
                  {{ act.nom_actividad }} ({{ act.horas || 0 }}h)
                </option>
              </select>
            </div>

            <div
              v-if="actividadPadreSeleccionada"
              class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900 text-xs space-y-1"
            >
              <p class="font-bold text-blue-900 dark:text-blue-200">
                Límites permitidos para esta actividad:
              </p>
              <p class="text-blue-800 dark:text-blue-300">
                Fechas: <strong>{{ actividadPadreSeleccionada.fecha_desde || 'S/F' }}</strong> al <strong>{{ actividadPadreSeleccionada.fecha_hasta || 'S/F' }}</strong>
              </p>
              <p class="text-blue-800 dark:text-blue-300">
                Horas disponibles: <strong>{{ actividadPadreSeleccionada.horas_sub_disponibles }} hrs</strong> (de {{ actividadPadreSeleccionada.horas || 0 }} hrs totales)
              </p>
            </div>

            <div v-if="formSubactividad.id_actividades" class="space-y-3 pt-1">
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  2. Nombre de la Subactividad <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="formSubactividad.nom_sub_actv"
                  type="text"
                  required
                  placeholder="Ej. 1.1.1 Socialización con la comunidad..."
                  class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                />
              </div>

              <div class="grid grid-cols-3 gap-2.5">
                <div>
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Desde *</label>
                  <input
                    v-model="formSubactividad.fecha_desde"
                    type="date"
                    required
                    :min="actividadPadreSeleccionada?.fecha_desde || undefined"
                    :max="actividadPadreSeleccionada?.fecha_hasta || undefined"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Hasta *</label>
                  <input
                    v-model="formSubactividad.fecha_hasta"
                    type="date"
                    required
                    :min="formSubactividad.fecha_desde || actividadPadreSeleccionada?.fecha_desde || undefined"
                    :max="actividadPadreSeleccionada?.fecha_hasta || undefined"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1"># Horas *</label>
                  <input
                    v-model.number="formSubactividad.horas"
                    type="number"
                    required
                    min="1"
                    :max="actividadPadreSeleccionada?.horas > 0 ? actividadPadreSeleccionada.horas_sub_disponibles : undefined"
                    class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                  />
                </div>
              </div>
            </div>

            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
              <button
                type="button"
                @click="modalSubactividadAbierto = false"
                class="h-9 px-4 rounded-lg border border-gray-300 text-xs font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="guardandoSub || !formSubactividad.id_actividades"
                class="h-9 px-4 rounded-lg bg-indigo-600 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
              >
                {{ guardandoSub ? 'Guardando...' : 'Guardar y Agregar Subactividad' }}
              </button>
            </div>
          </form>
        </div>
      </template>
    </Modal>

    <!-- ===================================================================== -->
    <!-- MODAL 3: SUBIR PDF FIRMADO                                            -->
    <!-- ===================================================================== -->
    <Modal v-if="modalSubirFirmadoAbierto" @close="modalSubirFirmadoAbierto = false">
      <template #body>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-4">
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
import debounce from "lodash.debounce";
import { getMe } from "@/store/auth";
import { useUsuario } from "@/composables/useUsuario";
import Modal from "@/components/Modal/Modal.vue";
import { mostraralertas2 } from "@/assets/js/function/funciones";
import { generarPdfInformeOficial } from '@/utils/generadorPdfVinculacion';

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

      // Filtros de vista principal
      periodosLectivos: [],
      filtroEstado: "TODOS",
      filtroPeriodo: "",
      filtroMes: "",
      filtroProyecto: "",
      filtroSoloDirector: false,

      // Modal Llenado
      modalLlenadoAbierto: false,
      formularioData: null,
      tabFormulario: "campos",
      anioSeleccionado: "",
      respuestasManuales: {},
      docentesSeleccionadosMap: {},
      matricesForm: {
        actividades_seguimiento: [],
        actividades_docentes: [],
        asistencia_estudiantes: [],
        beneficiarios: [],
        evidencias: [],
      },
      fotosNuevas: [],

      // Modal Subactividades
      modalSubactividadAbierto: false,
      guardandoSub: false,
      targetFilaSubactividad: null,
      agregarFilaAlCrearSub: false,
      formSubactividad: {
        id_actividades: null,
        nom_sub_actv: "",
        fecha_desde: "",
        fecha_hasta: "",
        horas: 1,
      },

      // Buscador estudiantes
      busquedaEstudiante: "",
      resultadosEstudiantes: [],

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
    hayFiltrosActivos() {
      return (
        this.filtroEstado !== "TODOS" ||
        this.filtroPeriodo !== "" ||
        this.filtroMes !== "" ||
        this.filtroProyecto !== "" ||
        this.filtroSoloDirector
      );
    },
    contadoresEstado() {
      const conteo = {
        TODOS: 0,
        PENDIENTES: 0,
        CORREGIR: 0,
        REVISION: 0,
        LISTOS: 0,
      };

      (this.proyectos || []).forEach((p) => {
        if (this.filtroProyecto && String(p.proyect_id) !== String(this.filtroProyecto)) return;
        if (this.filtroSoloDirector && !this.esDirector(p.funcion)) return;

        (p.habilitaciones || []).forEach((hab) => {
          if (this.filtroMes !== "" && Number(hab.mes) !== Number(this.filtroMes)) return;
          if (this.filtroPeriodo !== "" && String(hab.idper ?? p.idper ?? "") !== String(this.filtroPeriodo)) return;

          conteo.TODOS++;
          if (["HABILITADO", "NO_LLENADO"].includes(hab.estado)) {
            conteo.PENDIENTES++;
          } else if (hab.estado === "DEVUELTO_OBSERVACIONES") {
            conteo.CORREGIR++;
          } else if (hab.estado === "ENTREGADO_REVISION") {
            conteo.REVISION++;
          } else if (["LISTO_IMPRIMIR", "FIRMADO"].includes(hab.estado)) {
            conteo.LISTOS++;
          }
        });
      });

      return conteo;
    },
    proyectosFiltrados() {
      const hayFiltroInforme =
        this.filtroEstado !== "TODOS" || this.filtroMes !== "" || this.filtroPeriodo !== "";

      return (this.proyectos || [])
        .filter((p) => {
          if (this.filtroProyecto && String(p.proyect_id) !== String(this.filtroProyecto)) return false;
          if (this.filtroSoloDirector && !this.esDirector(p.funcion)) return false;
          return true;
        })
        .map((p) => {
          const habilitacionesFiltradas = (p.habilitaciones || []).filter((hab) => {
            if (this.filtroMes !== "" && Number(hab.mes) !== Number(this.filtroMes)) {
              return false;
            }
            if (this.filtroPeriodo !== "" && String(hab.idper ?? p.idper ?? "") !== String(this.filtroPeriodo)) {
              return false;
            }
            if (this.filtroEstado === "PENDIENTES") {
              return ["HABILITADO", "NO_LLENADO"].includes(hab.estado);
            }
            if (this.filtroEstado === "CORREGIR") {
              return hab.estado === "DEVUELTO_OBSERVACIONES";
            }
            if (this.filtroEstado === "REVISION") {
              return hab.estado === "ENTREGADO_REVISION";
            }
            if (this.filtroEstado === "LISTOS") {
              return ["LISTO_IMPRIMIR", "FIRMADO"].includes(hab.estado);
            }
            return true;
          });

          return {
            ...p,
            habilitacionesFiltradas,
          };
        })
        .filter((p) => (!hayFiltroInforme ? true : p.habilitacionesFiltradas.length > 0));
    },
    actividadPadreSeleccionada() {
      return this.obtenerActividadObj(this.formSubactividad.id_actividades);
    },
    actividadesFiltradasPorAnio() {
      const todas = this.formularioData?.catalogos_proyecto?.actividades || [];
      if (!this.anioSeleccionado) return todas;
      return todas.filter((a) => String(a.anio_actividad) === String(this.anioSeleccionado));
    },
    gruposPorComponente() {
      const grupos = [];
      const mapaComp = new Map();

      (this.matricesForm.actividades_seguimiento || []).forEach((fila, idx) => {
        const actObj = this.obtenerActividadObj(fila.id_actividades);
        const compKey = actObj?.id_obj_proy ? `OBJ_${actObj.id_obj_proy}` : "SIN_OBJETIVO";
        const compTitulo = actObj?.detalle_obj_proy || "Actividades Generales (Sin componente asignado)";

        if (!mapaComp.has(compKey)) {
          const grupo = {
            key: compKey,
            titulo: compTitulo,
            bloquesMap: new Map(),
            bloquesActividad: [],
            totalItems: 0,
          };
          mapaComp.set(compKey, grupo);
          grupos.push(grupo);
        }

        const grupo = mapaComp.get(compKey);
        const actKey = fila.id_actividades ? `ACT_${fila.id_actividades}` : `SIN_ACT_${idx}`;

        if (!grupo.bloquesMap.has(actKey)) {
          const bloque = { key: actKey, principales: [], subactividades: [], items: [] };
          grupo.bloquesMap.set(actKey, bloque);
          grupo.bloquesActividad.push(bloque);
        }

        const bloque = grupo.bloquesMap.get(actKey);
        if (fila.es_subactividad) {
          bloque.subactividades.push({ fila, idx });
        } else {
          bloque.principales.push({ fila, idx });
        }
        bloque.items = [...bloque.principales, ...bloque.subactividades];
        grupo.totalItems++;
      });

      return grupos;
    },
    docentesSeleccionadosCount() {
      return Object.values(this.docentesSeleccionadosMap).filter((v) => v?.seleccionado).length;
    },
  },
  created() {
    this.buscarEstudiantesDebounced = debounce(this.ejecutarBusquedaEstudiantes, 350);
  },
  async mounted() {
    try {
      this.isLoading = true;
      const [usuario] = await Promise.all([
        getMe(),
        this.cargarPeriodosLectivos(),
      ]);
      this.PersonalInfo = usuario;
      this.UsuarioInfo = useUsuario();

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
    async cargarPeriodosLectivos() {
      try {
        const res = await API.get(`${this.baseUrl}/getPeriodosLectivos`, {
          params: { all: "true" },
        });
        this.periodosLectivos = res.data?.data || res.data || [];
      } catch (e) {
        try {
          const resFallback = await API.get("/getPeriodosLectivos", {
            params: { all: "true" },
          });
          this.periodosLectivos = resFallback.data?.data || resFallback.data || [];
        } catch (err) {
          console.warn("No se pudieron cargar los períodos lectivos:", err);
          this.periodosLectivos = [];
        }
      }
    },

    limpiarFiltros() {
      this.filtroEstado = "TODOS";
      this.filtroPeriodo = "";
      this.filtroMes = "";
      this.filtroProyecto = "";
      this.filtroSoloDirector = false;
    },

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
          // Silencioso
        }
      }
    },

    getPhotoUrl(ci) {
      return `${API.defaults.baseURL}/vin/getFotoDocente/${ci}`;
    },

    esDirector(funcion) {
      if (!funcion) return false;
      const fn = funcion.toLowerCase();
      return fn.includes("director") && !fn.includes("codirector") && !fn.includes("co-director") && !fn.includes("subdirector");
    },

    async abrirModalLlenado(hab) {
      try {
        const res = await API.get(`${this.baseUrl}/docente/habilitaciones/${hab.id_habilitacion}/formulario`);
        this.formularioData = res.data;
        this.tabFormulario = "campos";
        this.anioSeleccionado = "";
        this.fotosNuevas = [];
        this.busquedaEstudiante = "";
        this.resultadosEstudiantes = [];

        const mapaResp = {};
        (res.data.campos || []).forEach((c) => {
          if (c.tipo_origen === "MANUAL") {
            mapaResp[c.id_campo_plantilla] = c.valor_respuesta || "";
          }
        });
        this.respuestasManuales = mapaResp;

        const mat = res.data.matrices || {};
        const seguimientoNormalizado = (mat.actividades_seguimiento || []).map((item) => ({
          ...item,
          es_subactividad: Boolean(item.id_subactividad),
        }));

        const mapaDocentes = {};
        (mat.actividades_docentes || []).forEach((row) => {
          const ci = row.CIInfPer || row.ciinfper;
          if (!ci) return;
          if (!mapaDocentes[ci]) {
            mapaDocentes[ci] = { seleccionado: true, asignaciones: [] };
          }
          mapaDocentes[ci].asignaciones.push({
            id_actividades: row.id_actividades || null,
            id_subactividad: row.id_subactividad || null,
            numero_semana: row.numero_semana || 1,
            fecha_inicio: row.fecha_inicio || "",
            fecha_fin: row.fecha_fin || "",
            numero_horas: row.numero_horas || 0,
            observaciones: row.observaciones || "",
          });
        });
        this.docentesSeleccionadosMap = mapaDocentes;

        const estudiantesNormalizados = (mat.asistencia_estudiantes || []).map((est) => ({
          ...est,
          CIInfPer: est.CIInfPer || est.ciinfper,
          horas_asignadas: est.horas_asignadas ?? 0,
          horas_cumplidas: est.horas_cumplidas ?? 0,
          asistio_sesion: est.asistio_sesion ?? 1,
          fecha_registro: est.fecha_registro || new Date().toISOString().slice(0, 10),
          estado_evaluacion: est.estado_evaluacion || "EN_PROCESO",
          observaciones: est.observaciones || "",
        }));

        const beneficiariosNormalizados = (mat.beneficiarios || []).map((ben) => ({
          ...ben,
          tipo_beneficiario: ben.tipo_beneficiario || "DIRECTO",
          nombres_apellidos: ben.nombres_apellidos || "",
          cedula_identidad: ben.cedula_identidad || "",
          sexo: ben.sexo || "NO_APLICA",
          edad: ben.edad ?? null,
          tiene_discapacidad: ben.tiene_discapacidad ? 1 : 0,
          tipo_grado_discapacidad: ben.tipo_grado_discapacidad || "",
          pueblo_nacionalidad: ben.pueblo_nacionalidad || "MESTIZO",
          movilidad_humana: ben.movilidad_humana ? 1 : 0,
          id_provincia: ben.id_provincia || null,
          id_canton: ben.id_canton || null,
          idparroquia: ben.idparroquia || null,
          grupo_comunidad_entidad: ben.grupo_comunidad_entidad || "",
          cantidad_personas: ben.cantidad_personas || 1,
          beneficio_generado: ben.beneficio_generado || "",
        }));

        const evidenciasNormalizadas = (mat.evidencias || []).map((ev) => ({
          ...ev,
          fecha_impronta_local: ev.fecha_impronta_foto
            ? String(ev.fecha_impronta_foto).replace(" ", "T").slice(0, 16)
            : new Date().toISOString().slice(0, 16),
          descripcion_pie_foto: ev.descripcion_pie_foto || "",
          coordenadas_lat_lng: ev.coordenadas_lat_lng || "",
        }));

        this.matricesForm = {
          actividades_seguimiento: seguimientoNormalizado,
          actividades_docentes: mat.actividades_docentes || [],
          asistencia_estudiantes: estudiantesNormalizados,
          beneficiarios: beneficiariosNormalizados,
          evidencias: evidenciasNormalizadas,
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

    obtenerActividadObj(idActividad) {
      if (!idActividad) return null;
      return (this.formularioData?.catalogos_proyecto?.actividades || []).find(
        (a) => Number(a.id_actividades) === Number(idActividad)
      ) || null;
    },

    obtenerSubactividadesDe(idActividad) {
      const act = this.obtenerActividadObj(idActividad);
      return act?.subactividades || [];
    },

    obtenerPlanificado(fila) {
      const act = this.obtenerActividadObj(fila.id_actividades);
      if (!act) return { desde: null, hasta: null, horas: 0 };

      if (fila.es_subactividad && fila.id_subactividad) {
        const sub = (act.subactividades || []).find(
          (s) => Number(s.id_subactividad) === Number(fila.id_subactividad)
        );
        if (sub) {
          return {
            desde: sub.fecha_desde,
            hasta: sub.fecha_hasta,
            horas: sub.horas,
          };
        }
      }

      return {
        desde: act.fecha_desde,
        hasta: act.fecha_hasta,
        horas: act.horas,
      };
    },

    cargarActividadesPorAnio() {
      const actividadesACargar = this.actividadesFiltradasPorAnio;
      if (!actividadesACargar.length) return;

      let agregadas = 0;

      actividadesACargar.forEach((act) => {
        const existeAct = this.matricesForm.actividades_seguimiento.some(
          (f) => !f.es_subactividad && Number(f.id_actividades) === Number(act.id_actividades)
        );
        if (!existeAct) {
          this.matricesForm.actividades_seguimiento.push({
            es_subactividad: false,
            id_actividades: act.id_actividades,
            id_subactividad: null,
            fecha_inicio_real: act.fecha_desde || "",
            fecha_fin_real: act.fecha_hasta || "",
            horas_ejecutadas: act.horas || 0,
            presupuesto_real_utlvte: 0,
            presupuesto_real_beneficiario: 0,
            porcentaje_cumplimiento: 0,
            estado_cumplimiento: "EN_PROCESO",
            observaciones: "",
          });
          agregadas++;
        }

        (act.subactividades || []).forEach((sub) => {
          const existeSub = this.matricesForm.actividades_seguimiento.some(
            (f) => f.es_subactividad && Number(f.id_subactividad) === Number(sub.id_subactividad)
          );
          if (!existeSub) {
            this.matricesForm.actividades_seguimiento.push({
              es_subactividad: true,
              id_actividades: act.id_actividades,
              id_subactividad: sub.id_subactividad,
              fecha_inicio_real: sub.fecha_desde || act.fecha_desde || "",
              fecha_fin_real: sub.fecha_hasta || act.fecha_hasta || "",
              horas_ejecutadas: sub.horas || 0,
              presupuesto_real_utlvte: 0,
              presupuesto_real_beneficiario: 0,
              porcentaje_cumplimiento: 0,
              estado_cumplimiento: "EN_PROCESO",
              observaciones: "",
            });
            agregadas++;
          }
        });
      });

      if (agregadas > 0) {
        mostraralertas2(`Se cargaron ${agregadas} actividades/subactividades planificadas.`, "success");
      } else {
        mostraralertas2("Las actividades y subactividades de este año ya se encuentran cargadas.", "info");
      }
    },

    abrirModalSubactividad(idActividad = null, targetObj = null, agregarFilaNueva = false) {
      this.targetFilaSubactividad = targetObj;
      this.agregarFilaAlCrearSub = agregarFilaNueva;
      const act = idActividad ? this.obtenerActividadObj(idActividad) : null;

      this.formSubactividad = {
        id_actividades: act ? act.id_actividades : null,
        nom_sub_actv: "",
        fecha_desde: act?.fecha_desde || "",
        fecha_hasta: act?.fecha_hasta || "",
        horas: act?.horas_sub_disponibles > 0 ? Math.min(1, act.horas_sub_disponibles) : 1,
      };
      this.modalSubactividadAbierto = true;
    },

    onSeleccionarActividadPadreModal() {
      const act = this.actividadPadreSeleccionada;
      if (act) {
        this.formSubactividad.fecha_desde = act.fecha_desde || "";
        this.formSubactividad.fecha_hasta = act.fecha_hasta || "";
        this.formSubactividad.horas = act.horas_sub_disponibles > 0 ? Math.min(1, act.horas_sub_disponibles) : 1;
      }
    },

    async guardarNuevaSubactividad() {
      const act = this.actividadPadreSeleccionada;
      if (!act) {
        mostraralertas2("Debes seleccionar primero la actividad principal.", "error");
        return;
      }

      if (act.fecha_desde && this.formSubactividad.fecha_desde < act.fecha_desde) {
        mostraralertas2(`La fecha desde no puede ser menor que ${act.fecha_desde}.`, "error");
        return;
      }
      if (act.fecha_hasta && this.formSubactividad.fecha_hasta > act.fecha_hasta) {
        mostraralertas2(`La fecha hasta no puede superar ${act.fecha_hasta}.`, "error");
        return;
      }
      if (act.horas > 0 && Number(this.formSubactividad.horas) > Number(act.horas_sub_disponibles)) {
        mostraralertas2(`Solo quedan ${act.horas_sub_disponibles} horas disponibles en esta actividad.`, "error");
        return;
      }

      this.guardandoSub = true;
      try {
        const idHab = this.formularioData.habilitacion.id_habilitacion;
        const res = await API.post(
          `${this.baseUrl}/docente/habilitaciones/${idHab}/subactividades`,
          this.formSubactividad
        );

        const nuevaSub = res.data?.data;
        if (nuevaSub) {
          const actObj = this.obtenerActividadObj(nuevaSub.id_actividades);
          if (actObj) {
            if (!Array.isArray(actObj.subactividades)) actObj.subactividades = [];
            actObj.subactividades.push(nuevaSub);
            actObj.horas_sub_disponibles = res.data?.horas_disponibles ?? actObj.horas_sub_disponibles;
          }

          if (this.targetFilaSubactividad) {
            this.targetFilaSubactividad.id_actividades = nuevaSub.id_actividades;
            this.targetFilaSubactividad.id_subactividad = nuevaSub.id_subactividad;
            if ("fecha_inicio" in this.targetFilaSubactividad) {
              this.targetFilaSubactividad.fecha_inicio = nuevaSub.fecha_desde || "";
              this.targetFilaSubactividad.fecha_fin = nuevaSub.fecha_hasta || "";
              this.targetFilaSubactividad.numero_horas = nuevaSub.horas || 0;
            }
          } else if (this.agregarFilaAlCrearSub) {
            this.matricesForm.actividades_seguimiento.push({
              es_subactividad: true,
              id_actividades: nuevaSub.id_actividades,
              id_subactividad: nuevaSub.id_subactividad,
              fecha_inicio_real: nuevaSub.fecha_desde || "",
              fecha_fin_real: nuevaSub.fecha_hasta || "",
              horas_ejecutadas: nuevaSub.horas || 0,
              presupuesto_real_utlvte: 0,
              presupuesto_real_beneficiario: 0,
              porcentaje_cumplimiento: 0,
              estado_cumplimiento: "EN_PROCESO",
              observaciones: "",
            });
          }
        }

        mostraralertas2("Subactividad creada y ubicada bajo su actividad principal.", "success");
        this.modalSubactividadAbierto = false;
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo registrar la subactividad.",
          "error"
        );
      } finally {
        this.guardandoSub = false;
      }
    },

    agregarFilaActividad(tipo = "ACTIVIDAD") {
      this.matricesForm.actividades_seguimiento.push({
        es_subactividad: tipo === "SUBACTIVIDAD",
        id_actividades: "",
        id_subactividad: null,
        fecha_inicio_real: "",
        fecha_fin_real: "",
        horas_ejecutadas: 0,
        presupuesto_real_utlvte: 0,
        presupuesto_real_beneficiario: 0,
        porcentaje_cumplimiento: 0,
        estado_cumplimiento: "EN_PROCESO",
        observaciones: "",
      });
    },

    estaDocenteSeleccionado(ciDoc) {
      return Boolean(this.docentesSeleccionadosMap[ciDoc]?.seleccionado);
    },

    obtenerAsignacionesDocente(ciDoc) {
      return this.docentesSeleccionadosMap[ciDoc]?.asignaciones || [];
    },

    toggleDocenteParticipante(doc) {
      const ci = doc.ciinfper_doc;
      if (this.estaDocenteSeleccionado(ci)) {
        delete this.docentesSeleccionadosMap[ci];
      } else {
        this.docentesSeleccionadosMap[ci] = {
          seleccionado: true,
          asignaciones: [],
        };
      }
    },

    seleccionarTodosDocentes() {
      const todos = this.formularioData?.catalogos_proyecto?.docentes_proyecto || [];
      todos.forEach((doc) => {
        if (!this.estaDocenteSeleccionado(doc.ciinfper_doc)) {
          this.docentesSeleccionadosMap[doc.ciinfper_doc] = {
            seleccionado: true,
            asignaciones: [],
          };
        }
      });
    },

    agregarAsignacionDocente(ciDoc) {
      if (!this.docentesSeleccionadosMap[ciDoc]) {
        this.docentesSeleccionadosMap[ciDoc] = { seleccionado: true, asignaciones: [] };
      }
      this.docentesSeleccionadosMap[ciDoc].asignaciones.push({
        id_actividades: null,
        id_subactividad: null,
        numero_semana: 1,
        fecha_inicio: "",
        fecha_fin: "",
        numero_horas: 0,
        observaciones: "",
      });
    },

    eliminarAsignacionDocente(ciDoc, idx) {
      if (this.docentesSeleccionadosMap[ciDoc]?.asignaciones) {
        this.docentesSeleccionadosMap[ciDoc].asignaciones.splice(idx, 1);
      }
    },

    onCambioActividadDocente(asig) {
      asig.id_subactividad = null;
      const act = this.obtenerActividadObj(asig.id_actividades);
      if (act) {
        asig.fecha_inicio = act.fecha_desde || "";
        asig.fecha_fin = act.fecha_hasta || "";
        asig.numero_horas = act.horas || 0;
      }
    },

    onCambioSubactividadDocente(asig) {
      const subs = this.obtenerSubactividadesDe(asig.id_actividades);
      const sub = subs.find((s) => Number(s.id_subactividad) === Number(asig.id_subactividad));
      if (sub) {
        asig.fecha_inicio = sub.fecha_desde || asig.fecha_inicio;
        asig.fecha_fin = sub.fecha_hasta || asig.fecha_fin;
        asig.numero_horas = sub.horas ?? asig.numero_horas;
      }
    },

    onBuscarEstudiantesInput() {
      if (this.busquedaEstudiante.trim().length < 2) {
        this.resultadosEstudiantes = [];
        return;
      }
      this.buscarEstudiantesDebounced();
    },

    async ejecutarBusquedaEstudiantes() {
      try {
        const res = await API.get(`${this.baseUrl}/docente/estudiantes/buscar`, {
          params: { q: this.busquedaEstudiante.trim() },
        });
        this.resultadosEstudiantes = res.data?.data || [];
      } catch (e) {
        this.resultadosEstudiantes = [];
      }
    },

    agregarEstudianteParticipante(est) {
      const yaExiste = this.matricesForm.asistencia_estudiantes.some((e) => e.CIInfPer === est.CIInfPer);
      if (!yaExiste) {
        this.matricesForm.asistencia_estudiantes.push({
          CIInfPer: est.CIInfPer,
          nombre_completo: `${est.ApellInfPer} ${est.ApellMatInfPer} ${est.NombInfPer}`.trim(),
          horas_asignadas: 0,
          horas_cumplidas: 0,
          asistio_sesion: 1,
          fecha_registro: new Date().toISOString().slice(0, 10),
          estado_evaluacion: "EN_PROCESO",
          observaciones: `${est.siglas || ""} - ${est.NombCarr || ""}`.trim(),
        });
      }
      this.busquedaEstudiante = "";
      this.resultadosEstudiantes = [];
    },

    precargarEstudiantesProyecto() {
      const delProyecto = this.formularioData?.catalogos_proyecto?.estudiantes_proyecto || [];
      delProyecto.forEach((est) => {
        const yaExiste = this.matricesForm.asistencia_estudiantes.some((e) => e.CIInfPer === est.CIInfPer);
        if (!yaExiste) {
          this.matricesForm.asistencia_estudiantes.push({
            CIInfPer: est.CIInfPer,
            nombre_completo: est.nombre_completo,
            horas_asignadas: est.horas_asignadas || 0,
            horas_cumplidas: 0,
            asistio_sesion: 1,
            fecha_registro: new Date().toISOString().slice(0, 10),
            estado_evaluacion: "EN_PROCESO",
            observaciones: est.NombCarr || "",
          });
        }
      });
    },

    agregarFilaBeneficiario() {
      this.matricesForm.beneficiarios.push({
        tipo_beneficiario: "DIRECTO",
        nombres_apellidos: "",
        cedula_identidad: "",
        sexo: "NO_APLICA",
        edad: null,
        tiene_discapacidad: 0,
        tipo_grado_discapacidad: "",
        pueblo_nacionalidad: "MESTIZO",
        movilidad_humana: 0,
        id_provincia: null,
        id_canton: null,
        idparroquia: null,
        grupo_comunidad_entidad: "",
        cantidad_personas: 1,
        beneficio_generado: "",
      });
    },

    obtenerCantonesPorProvincia(idProvincia) {
      if (!idProvincia) return [];
      const provincias = this.formularioData?.catalogos_proyecto?.provincias || [];
      const cantones = this.formularioData?.catalogos_proyecto?.cantones || [];
      const provObj = provincias.find((p) => Number(p.id_provincia) === Number(idProvincia));
      if (!provObj) return [];

      return cantones.filter(
        (c) =>
          String(c.codigoprovincia) === String(provObj.codigo) ||
          Number(c.codigoprovincia) === Number(provObj.id_provincia)
      );
    },

    obtenerParroquiasPorCanton(idCanton) {
      if (!idCanton) return [];
      const cantones = this.formularioData?.catalogos_proyecto?.cantones || [];
      const parroquias = this.formularioData?.catalogos_proyecto?.parroquias || [];
      const cantObj = cantones.find((c) => Number(c.id_canton) === Number(idCanton));
      if (!cantObj) return [];

      return parroquias.filter(
        (p) =>
          String(p.codigocanton) === String(cantObj.codigo) ||
          Number(p.codigocanton) === Number(cantObj.id_canton)
      );
    },

    onCambioProvinciaBeneficiario(ben) {
      ben.id_canton = null;
      ben.idparroquia = null;
    },

    onCambioCantonBeneficiario(ben) {
      ben.idparroquia = null;
    },

    fechaHoraActualLocal() {
      const ahora = new Date();
      const pad = (n) => String(n).padStart(2, "0");
      return `${ahora.getFullYear()}-${pad(ahora.getMonth() + 1)}-${pad(ahora.getDate())}T${pad(ahora.getHours())}:${pad(ahora.getMinutes())}`;
    },

    quitarFotoNueva(idx) {
      const item = this.fotosNuevas[idx];
      if (item?.preview) {
        URL.revokeObjectURL(item.preview);
      }
      this.fotosNuevas.splice(idx, 1);
    },

    obtenerUbicacionEvidencia(item) {
      if (!navigator.geolocation) {
        mostraralertas2("Tu navegador no soporta geolocalización.", "warning");
        return;
      }
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          item.coordenadas_lat_lng = `${pos.coords.latitude.toFixed(6)}, ${pos.coords.longitude.toFixed(6)}`;
        },
        () => {
          mostraralertas2("No se pudo obtener la ubicación GPS. Puedes escribirla manualmente.", "warning");
        }
      );
    },

    onSeleccionarFotos(e) {
      const archivos = Array.from(e.target.files || []);
      const fechaDefecto = this.fechaHoraActualLocal();

      archivos.forEach((file) => {
        const esImagen = file.type.startsWith("image/");
        this.fotosNuevas.push({
          file,
          preview: esImagen ? URL.createObjectURL(file) : null,
          fecha_impronta_foto: fechaDefecto,
          descripcion_pie_foto: file.name.replace(/\.[^/.]+$/, ""),
          coordenadas_lat_lng: "",
        });
      });

      e.target.value = "";
    },

    async enviarFormulario(accion) {
      for (let i = 0; i < this.matricesForm.actividades_seguimiento.length; i++) {
        const f = this.matricesForm.actividades_seguimiento[i];
        if (f.es_subactividad && f.id_actividades && !f.id_subactividad) {
          mostraralertas2(`En la fila #${i + 1} (Subactividad), debes seleccionar o crear la subactividad.`, "error");
          return;
        }
      }

      const docentesPayload = [];
      for (const [ci, info] of Object.entries(this.docentesSeleccionadosMap)) {
        if (!info?.seleccionado) continue;
        for (const asig of info.asignaciones || []) {
          if (!asig.id_actividades && !asig.id_subactividad) continue;
          if (!asig.id_actividades || !asig.id_subactividad) {
            mostraralertas2(
              `Para el docente con CI ${ci}, debes seleccionar tanto la actividad como la subactividad.`,
              "error"
            );
            return;
          }
          docentesPayload.push({
            CIInfPer: ci,
            id_actividades: asig.id_actividades,
            id_subactividad: asig.id_subactividad,
            numero_semana: asig.numero_semana || 1,
            fecha_inicio: asig.fecha_inicio,
            fecha_fin: asig.fecha_fin,
            numero_horas: asig.numero_horas || 0,
            observaciones: asig.observaciones || "",
          });
        }
      }

      this.guardando = true;
      try {
        const idHab = this.formularioData.habilitacion.id_habilitacion;
        const formData = new FormData();
        formData.append("accion", accion);

        Object.entries(this.respuestasManuales).forEach(([idCampo, valor]) => {
          formData.append(`respuestas_manuales[${idCampo}]`, valor ?? "");
        });

        const seguimientoPayload = this.matricesForm.actividades_seguimiento.map((f) => ({
          ...f,
          id_subactividad: f.es_subactividad ? f.id_subactividad : null,
        }));

        formData.append("actividades_seguimiento", JSON.stringify(seguimientoPayload));
        formData.append("actividades_docentes", JSON.stringify(docentesPayload));
        formData.append("asistencia_estudiantes", JSON.stringify(this.matricesForm.asistencia_estudiantes));
        formData.append("beneficiarios", JSON.stringify(this.matricesForm.beneficiarios));

        const evidenciasExistentesPayload = this.matricesForm.evidencias.map((ev) => ({
          id: ev.id,
          fecha_impronta_foto: ev.fecha_impronta_local || ev.fecha_impronta_foto,
          descripcion_pie_foto: ev.descripcion_pie_foto || "",
          coordenadas_lat_lng: ev.coordenadas_lat_lng || "",
        }));
        formData.append("evidencias_existentes", JSON.stringify(evidenciasExistentesPayload));

        this.fotosNuevas.forEach((item, idx) => {
          formData.append(`evidencias_fotos[${idx}]`, item.file);
          formData.append(`evidencias_fechas[${idx}]`, item.fecha_impronta_foto || this.fechaHoraActualLocal());
          formData.append(`evidencias_descripciones[${idx}]`, item.descripcion_pie_foto || item.file.name);
          formData.append(`evidencias_coordenadas[${idx}]`, item.coordenadas_lat_lng || "");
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
        const { data } = await API.get(`${this.baseUrl}/docente/habilitaciones/${hab.id_habilitacion}/generar-pdf`);
        if (data.error) {
          mostraralertas2(data.mensaje, "error");
          return;
        }
        await generarPdfInformeOficial(data);
      } catch (error) {
        console.error("Error generando PDF:", error);
        mostraralertas2(error.response?.data?.mensaje || "No se pudo generar el PDF oficial.", "error");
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

    badgeCumplimiento(estado) {
      const map = {
        EN_PROCESO: "bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300",
        CONCLUIDA: "bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300",
        NO_CONCLUIDA: "bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300",
        REPROGRAMADA: "bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300",
      };
      return map[estado] || "bg-gray-100 text-gray-700";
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