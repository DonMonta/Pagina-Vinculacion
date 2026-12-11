<template>
  <div
    class="overflow-hidden rounded-2xl border border-gray-200 bg-white px-4 pb-6 pt-4 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6"
  >
    <!-- PESTAÑAS PRINCIPALES -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 mb-5 border-b border-gray-100 dark:border-gray-800">
      <div class="inline-flex p-1 rounded-xl bg-gray-100 dark:bg-gray-800/80">
        <button
          type="button"
          @click="cambiarPestana('proyectos')"
          :class="[
            'px-4 py-2 rounded-lg text-xs font-semibold transition-all',
            pestanaActiva === 'proyectos'
              ? 'bg-white text-brand-600 shadow-sm dark:bg-gray-900 dark:text-brand-400'
              : 'text-gray-600 hover:text-gray-800 dark:text-gray-400',
          ]"
        >
          Proyectos Aprobados y Avance
        </button>
        <button
          type="button"
          @click="cambiarPestana('revision')"
          :class="[
            'px-4 py-2 rounded-lg text-xs font-semibold transition-all flex items-center gap-2',
            pestanaActiva === 'revision'
              ? 'bg-white text-brand-600 shadow-sm dark:bg-gray-900 dark:text-brand-400'
              : 'text-gray-600 hover:text-gray-800 dark:text-gray-400',
          ]"
        >
          Bandeja de Revisión de Informes
        </button>
      </div>

      <button
        type="button"
        @click="refrescarVista"
        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
      >
        Actualizar datos
      </button>
    </div>

    <!-- BARRA DE FILTROS (CONVOCATORIA VINCULACIÓN, PERIODO, AÑO, MES) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-6">
      <!-- Buscador -->
      <div class="lg:col-span-1">
        <input
          v-model="filtros.search_query"
          @input="debouncedBuscar"
          type="text"
          placeholder="Buscar proyecto o código..."
          class="h-10 w-full rounded-lg border border-gray-200 bg-transparent px-3 text-xs text-gray-800 focus:border-brand-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
        />
      </div>

      <!-- Convocatoria VINCULACIÓN -->
      <div>
        <select
          v-model="filtros.id_convocatoria"
          @change="aplicarFiltros"
          class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          <option value="">Todas las convocatorias (Vinculación)</option>
          <option
            v-for="c in catalogos.convocatorias"
            :key="c.id_convocatoria"
            :value="c.id_convocatoria"
          >
            {{ nombreConvocatoria(c) }}
          </option>
        </select>
      </div>

      <!-- Periodo Lectivo -->
      <div>
        <select
          v-model="filtros.idper"
          @change="aplicarFiltros"
          class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          <option value="">Todos los periodos lectivos</option>
          <option v-for="p in catalogos.periodos" :key="p.idper" :value="p.idper">
            {{ nombrePeriodo(p) }}
          </option>
        </select>
      </div>

      <!-- Año -->
      <div>
        <select
          v-model="filtros.anio"
          @change="aplicarFiltros"
          class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          <option value="">Todos los años</option>
          <option v-for="a in catalogos.anios" :key="a" :value="a">Año {{ a }}</option>
        </select>
      </div>

      <!-- Mes -->
      <div>
        <select
          v-model="filtros.mes"
          @change="aplicarFiltros"
          class="h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          <option value="">Todos los meses</option>
          <option v-for="m in meses" :key="m.num" :value="m.num">{{ m.nombre }}</option>
        </select>
      </div>
    </div>

    <!-- ===================================================================== -->
    <!-- VISTA 1: PROYECTOS APROBADOS, BARRA DE AVANCE Y HABILITACIÓN          -->
    <!-- ===================================================================== -->
    <div v-if="pestanaActiva === 'proyectos'">
      <div v-if="cargando" class="py-14 flex flex-col items-center justify-center gap-3">
        <span class="animate-spin h-8 w-8 border-4 border-brand-500 border-t-transparent rounded-full"></span>
        <p class="text-xs font-medium text-gray-500">Cargando proyectos aprobados y métricas...</p>
      </div>

      <div
        v-else-if="proyectos.length === 0"
        class="py-14 text-center rounded-xl border border-dashed border-gray-200 dark:border-gray-800"
      >
        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">
          No hay proyectos aprobados con formatos asignados para los filtros seleccionados.
        </p>
        <p class="text-xs text-gray-400 mt-1">
          Asegúrate de que los proyectos tengan proyect_aprobado = 1 y formatos asignados desde la gestión de plantillas.
        </p>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="proy in proyectos"
          :key="proy.proyect_id"
          class="rounded-xl border border-gray-200 bg-gray-50/40 p-5 dark:border-gray-800 dark:bg-gray-900/40 transition-all hover:border-brand-300"
        >
          <!-- Cabecera del Proyecto -->
          <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 pb-4 border-b border-gray-200/70 dark:border-gray-800">
            <div class="space-y-1 max-w-2xl">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-brand-500/10 text-brand-600 dark:text-brand-400">
                  {{ proy.proyect_cod || `PROY-${proy.proyect_id}` }}
                </span>
                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                  Aprobado
                </span>
                <span class="text-xs text-gray-400">
                  {{ nombreConvocatoria(proy.convocatoria) }}
                </span>
              </div>

              <h3 class="text-sm font-bold text-gray-800 dark:text-white leading-snug">
                {{ proy.proyect_nombre }}
              </h3>

              <p class="text-xs text-gray-500 dark:text-gray-400">
                Director(a): <span class="font-medium text-gray-700 dark:text-gray-300">{{ proy.director }}</span>
                <span v-if="proy.fechainicio || proy.fechafin" class="ml-2">
                  • Vigencia: {{ proy.fechainicio || 'N/D' }} al {{ proy.fechafin || 'N/D' }}
                </span>
              </p>
            </div>

            <!-- Indicadores de Progreso: Filtro + Mes Actual -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full lg:w-[440px] shrink-0">
              <!-- Barra de Progreso según filtro (Mes/Periodo/Año) -->
              <div class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800">
                <div class="flex items-center justify-between text-[11px] mb-1.5">
                  <span class="font-semibold text-gray-600 dark:text-gray-400">
                    Avance ({{ etiquetaFiltroActivo }})
                  </span>
                  <span class="font-bold text-brand-600 dark:text-brand-400">
                    {{ proy.porcentaje_avance_filtro }}%
                  </span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="colorBarraProgreso(proy.porcentaje_avance_filtro)"
                    :style="{ width: `${Math.min(100, proy.porcentaje_avance_filtro)}%` }"
                  ></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-1">
                  {{ proy.total_entregas_filtradas }} informe(s) en el rango
                </p>
              </div>

              <!-- Estado del Mes Actual -->
              <div class="p-3 rounded-xl bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800">
                <div class="flex items-center justify-between text-[11px] mb-1">
                  <span class="font-semibold text-gray-600 dark:text-gray-400">Este mes</span>
                  <span
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                    :class="
                      proy.estado_mes_actual.ha_llenado
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400'
                        : proy.estado_mes_actual.tiene_habilitado
                        ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400'
                        : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
                    "
                  >
                    {{ proy.estado_mes_actual.etiqueta }}
                  </span>
                </div>
                <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden mt-1.5">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="colorBarraProgreso(proy.estado_mes_actual.porcentaje_llenado)"
                    :style="{ width: `${Math.min(100, proy.estado_mes_actual.porcentaje_llenado)}%` }"
                  ></div>
                </div>
                <p class="text-[10px] text-gray-400 mt-1 truncate">
                  {{
                    proy.estado_mes_actual.fecha_limite
                      ? `Límite: ${proy.estado_mes_actual.fecha_limite}`
                      : 'Habilita un formato para este mes'
                  }}
                </p>
              </div>
            </div>
          </div>

          <!-- Listado de Formatos Asignados al Proyecto -->
          <div class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2.5">
              Formatos / Anexos Asignados ({{ proy.formatos.length }})
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
              <div
                v-for="fmt in proy.formatos"
                :key="fmt.id_proyecto_formato"
                class="flex flex-col justify-between p-3.5 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
              >
                <div>
                  <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-xs font-bold text-brand-600 dark:text-brand-400">
                      {{ fmt.codigo_formato }}
                    </span>
                  </div>

                  <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                    {{ fmt.nombre_formato }}
                  </p>

                  <div v-if="fmt.ultima_habilitacion" class="mt-2 text-[11px] text-gray-500 dark:text-gray-400 space-y-0.5">
                    <p>
                      Límite: <span class="font-medium">{{ formatearFechaHora(fmt.ultima_habilitacion.fecha_limite) }}</span>
                    </p>
                    <p>
                      Avance entrega: <span class="font-bold">{{ fmt.ultima_habilitacion.porcentaje_llenado }}%</span>
                    </p>
                  </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                  <div class="flex items-center gap-1.5">
                    <button
                      type="button"
                      @click="abrirModalHabilitar(proy, fmt)"
                      class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-500 text-white text-[11px] font-semibold hover:bg-brand-600 transition-colors"
                    >
                      Habilitar llenado
                    </button>

                    <button
                      v-if="fmt.ultima_habilitacion"
                      type="button"
                      @click="verDetalleInforme(fmt.ultima_habilitacion.id_habilitacion)"
                      class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 text-[11px] font-medium hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      Revisar / Ver
                    </button>
                  </div>

                  <button
                    v-if="fmt.puede_eliminar"
                    type="button"
                    @click="confirmarEliminarAsignacion(proy, fmt)"
                    title="Eliminar asignación (sin información llenada)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50/70 text-red-600 text-[11px] font-semibold hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-950/70 transition-colors"
                  >
                    Eliminar
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Paginación Proyectos -->
      <div v-if="proyectos.length > 0" class="mt-5 flex items-center justify-between">
        <p class="text-xs text-gray-500">
          Página {{ paginacionProyectos.current_page }} de {{ paginacionProyectos.last_page }}
        </p>
        <div class="inline-flex gap-2">
          <button
            type="button"
            :disabled="paginacionProyectos.current_page <= 1"
            @click="cargarProyectos(paginacionProyectos.current_page - 1)"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-medium disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
          >
            Anterior
          </button>
          <button
            type="button"
            :disabled="paginacionProyectos.current_page >= paginacionProyectos.last_page"
            @click="cargarProyectos(paginacionProyectos.current_page + 1)"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-medium disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
          >
            Siguiente
          </button>
        </div>
      </div>
    </div>

    <!-- ===================================================================== -->
    <!-- VISTA 2: BANDEJA DE REVISIÓN DE INFORMES ENTREGADOS                   -->
    <!-- ===================================================================== -->
    <div v-if="pestanaActiva === 'revision'">
      <!-- Subfiltros por estado de revisión -->
      <div class="flex flex-wrap items-center gap-2 mb-4">
        <button
          v-for="est in estadosFiltroRevision"
          :key="est.valor"
          type="button"
          @click="filtrarPorEstadoRevision(est.valor)"
          :class="[
            'px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors',
            filtroEstadoRevision === est.valor
              ? 'bg-brand-600 text-white border-brand-600'
              : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 dark:bg-gray-900 dark:text-gray-300 dark:border-gray-700',
          ]"
        >
          {{ est.etiqueta }}
        </button>
      </div>

      <div class="max-w-full overflow-x-auto rounded-xl border border-gray-100 shadow-sm dark:border-gray-800">
        <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
          <thead class="bg-gray-50/80 dark:bg-gray-900/60">
            <tr>
              <th class="py-3.5 px-4 text-left text-xs font-bold uppercase text-gray-500">Proyecto</th>
              <th class="py-3.5 px-4 text-left text-xs font-bold uppercase text-gray-500">Informe / Anexo</th>
              <th class="py-3.5 px-4 text-left text-xs font-bold uppercase text-gray-500">Mes / Periodo</th>
              <th class="py-3.5 px-4 text-left text-xs font-bold uppercase text-gray-500">Fecha Límite</th>
              <th class="py-3.5 px-4 text-center text-xs font-bold uppercase text-gray-500">Llenado</th>
              <th class="py-3.5 px-4 text-center text-xs font-bold uppercase text-gray-500">Estado</th>
              <th class="py-3.5 px-4 text-right text-xs font-bold uppercase text-gray-500">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 bg-white dark:bg-gray-950 dark:divide-gray-800">
            <tr v-if="cargando">
              <td colspan="7" class="py-12 text-center text-xs text-gray-500">
                Cargando informes entregados...
              </td>
            </tr>

            <tr v-else-if="entregasRevision.length === 0">
              <td colspan="7" class="py-12 text-center text-xs text-gray-500">
                No existen informes registrados con los criterios seleccionados.
              </td>
            </tr>

            <tr
              v-else
              v-for="item in entregasRevision"
              :key="item.id_habilitacion"
              class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]"
            >
              <td class="py-3.5 px-4 align-top">
                <span class="text-[11px] font-bold text-brand-600 dark:text-brand-400">
                  {{ item.proyecto?.proyect_cod || `PROY-${item.proyect_id}` }}
                </span>
                <p class="text-xs font-semibold text-gray-800 dark:text-white line-clamp-2 max-w-xs">
                  {{ item.proyecto?.proyect_nombre || item.proyecto?.proyect_titulo }}
                </p>
              </td>

              <td class="py-3.5 px-4 align-top">
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                  {{ item.plantilla?.codigo_formato }}
                </span>
                <p class="text-xs text-gray-700 dark:text-gray-300 mt-1">
                  {{ item.plantilla?.nombre_formato }}
                </p>
              </td>

              <td class="py-3.5 px-4 align-top text-xs text-gray-600 dark:text-gray-300">
                <p v-if="item.mes">Mes: <strong>{{ nombreMes(item.mes) }}</strong> {{ item.anio || '' }}</p>
                <p v-else-if="item.anio">Año: <strong>{{ item.anio }}</strong></p>
                <p v-if="item.periodo_lectivo" class="text-[11px] text-gray-400">
                  {{ nombrePeriodo(item.periodo_lectivo) }}
                </p>
              </td>

              <td class="py-3.5 px-4 align-top text-xs text-gray-600 dark:text-gray-300">
                {{ formatearFechaHora(item.fecha_limite) }}
              </td>

              <td class="py-3.5 px-4 align-top text-center">
                <div class="w-24 mx-auto">
                  <span class="text-xs font-bold text-gray-800 dark:text-white">{{ item.porcentaje_llenado }}%</span>
                  <div class="w-full h-1.5 rounded-full bg-gray-100 dark:bg-gray-800 mt-1 overflow-hidden">
                    <div
                      class="h-full rounded-full"
                      :class="colorBarraProgreso(item.porcentaje_llenado)"
                      :style="{ width: `${Math.min(100, item.porcentaje_llenado)}%` }"
                    ></div>
                  </div>
                </div>
              </td>

              <td class="py-3.5 px-4 align-top text-center">
                <span
                  class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold"
                  :class="badgeEstado(item.estado)"
                >
                  {{ textoEstado(item.estado) }}
                </span>
                <p
                  v-if="item.fecha_subida_firmado"
                  class="text-[10px] text-teal-600 dark:text-teal-400 font-medium mt-1"
                >
                  Firmado: {{ formatearFechaHora(item.fecha_subida_firmado) }}
                </p>
                <p
                  v-else-if="item.observaciones_revision"
                  class="text-[10px] text-gray-400 mt-1 max-w-[180px] truncate mx-auto"
                  :title="item.observaciones_revision"
                >
                  Obs: {{ item.observaciones_revision }}
                </p>
              </td>

              <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1.5">
                  <button
                    type="button"
                    @click="verDetalleInforme(item.id_habilitacion)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700"
                  >
                    Visualizar y Revisar
                  </button>

                  <button
                    v-if="item.puede_eliminar"
                    type="button"
                    @click="confirmarEliminarHabilitacion(item)"
                    title="Eliminar registro sin llenar"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50/70 text-red-600 text-xs font-semibold hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-950/70 transition-colors"
                  >
                    Eliminar
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginación Revisión -->
      <div v-if="entregasRevision.length > 0" class="mt-5 flex items-center justify-between">
        <p class="text-xs text-gray-500">
          Página {{ paginacionRevision.current_page }} de {{ paginacionRevision.last_page }}
        </p>
        <div class="inline-flex gap-2">
          <button
            type="button"
            :disabled="paginacionRevision.current_page <= 1"
            @click="cargarBandejaRevision(paginacionRevision.current_page - 1)"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-medium disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
          >
            Anterior
          </button>
          <button
            type="button"
            :disabled="paginacionRevision.current_page >= paginacionRevision.last_page"
            @click="cargarBandejaRevision(paginacionRevision.current_page + 1)"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-medium disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
          >
            Siguiente
          </button>
        </div>
      </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: HABILITAR LLENADO DE INFORME CON FECHA LÍMITE                -->
    <!-- ===================================================================== -->
    <Modal v-if="modalHabilitarAbierto" @close="modalHabilitarAbierto = false">
      <template #body>
        <div class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
          <h3 class="text-base font-bold text-gray-800 dark:text-white">
            Habilitar Informe para Llenado
          </h3>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Proyecto: <strong>{{ proyectoSeleccionado?.proyect_nombre }}</strong>
          </p>
          <p class="text-xs text-brand-600 dark:text-brand-400 font-semibold mt-0.5">
            Formato: {{ formatoSeleccionado?.codigo_formato }} - {{ formatoSeleccionado?.nombre_formato }}
          </p>

          <form @submit.prevent="guardarHabilitacion" class="mt-4 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Mes</label>
                <select
                  v-model="formHabilitar.mes"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="">No aplica</option>
                  <option v-for="m in meses" :key="m.num" :value="m.num">{{ m.nombre }}</option>
                </select>
              </div>

              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Año</label>
                <select
                  v-model="formHabilitar.anio"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option v-for="a in catalogos.anios" :key="a" :value="a">{{ a }}</option>
                </select>
              </div>

              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Periodo</label>
                <select
                  v-model="formHabilitar.idper"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="">Opcional</option>
                  <option v-for="p in catalogos.periodos" :key="p.idper" :value="p.idper">
                    {{ nombrePeriodo(p) }}
                  </option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                Fecha y Hora Límite de Entrega <span class="text-red-500">*</span>
              </label>
              <input
                v-model="formHabilitar.fecha_limite"
                type="datetime-local"
                required
                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:text-white"
              />
              <p class="text-[11px] text-gray-400 mt-1">
                Al cerrarse esta fecha, el sistema pasará el informe automáticamente a "Entregado para revisión" (si fue llenado) o "No se ha llenado".
              </p>
            </div>

            <div>
              <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                Indicaciones para el equipo ejecutor
              </label>
              <textarea
                v-model="formHabilitar.indicaciones_habilitacion"
                rows="3"
                placeholder="Ej: Adjuntar evidencias fotográficas con fecha impresa y listado de beneficiarios del mes..."
                class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white"
              ></textarea>
            </div>

            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
              <button
                type="button"
                @click="modalHabilitarAbierto = false"
                class="h-9 px-4 rounded-lg border border-gray-300 text-xs font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="guardando"
                class="h-9 px-4 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50"
              >
                {{ guardando ? 'Habilitando...' : 'Habilitar Llenado' }}
              </button>
            </div>
          </form>
        </div>
      </template>
    </Modal>

    <!-- ===================================================================== -->
    <!-- MODAL 2: VISUALIZAR INFORME LLENO Y APROBAR / DEVOLVER CON OBS.       -->
    <!-- ===================================================================== -->
    <Modal v-if="modalDetalleAbierto" @close="cerrarModalDetalle">
      <template #body>
        <div
          v-if="detalleActual"
          class="relative w-full max-w-6xl max-h-[92vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-5"
        >
          <!-- =============================================================== -->
          <!-- ENCABEZADO Y FICHA GENERAL DEL INFORME                          -->
          <!-- =============================================================== -->
          <div class="flex items-start justify-between gap-4 pb-4 border-b border-gray-200 dark:border-gray-800">
            <div class="space-y-1.5">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-brand-500/10 text-brand-600 dark:text-brand-400">
                  {{ detalleActual.habilitacion.plantilla?.codigo_formato }}
                </span>
                <span
                  class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                  :class="badgeEstado(detalleActual.habilitacion.estado)"
                >
                  {{ textoEstado(detalleActual.habilitacion.estado) }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                  Llenado: {{ detalleActual.habilitacion.porcentaje_llenado }}%
                </span>
                <span
                  v-if="detalleActual.habilitacion.plantilla?.resolucion"
                  class="text-[11px] text-gray-400"
                >
                  Res. {{ detalleActual.habilitacion.plantilla.resolucion }} (v{{ detalleActual.habilitacion.plantilla.version }})
                </span>
              </div>

              <h3 class="text-base font-bold text-gray-800 dark:text-white">
                {{ detalleActual.habilitacion.plantilla?.nombre_formato }}
              </h3>

              <p class="text-xs text-gray-700 dark:text-gray-300">
                <span class="font-bold text-brand-600 dark:text-brand-400">
                  {{ detalleActual.habilitacion.proyecto?.proyect_cod }}
                </span>
                — {{ detalleActual.habilitacion.proyecto?.proyect_nombre }}
              </p>

              <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-500 dark:text-gray-400 pt-0.5">
                <span>
                  Convocatoria: <strong>{{ nombreConvocatoria(detalleActual.habilitacion.proyecto?.invi_convocatoria) }}</strong>
                </span>
                <span v-if="detalleActual.habilitacion.mes">
                  Mes Reportado: <strong>{{ nombreMes(detalleActual.habilitacion.mes) }} {{ detalleActual.habilitacion.anio || '' }}</strong>
                </span>
                <span v-if="detalleActual.habilitacion.periodo_lectivo">
                  Periodo Lectivo: <strong>{{ nombrePeriodo(detalleActual.habilitacion.periodo_lectivo) }}</strong>
                </span>
                <span>
                  Fecha Límite: <strong>{{ formatearFechaHora(detalleActual.habilitacion.fecha_limite) }}</strong>
                </span>
                <span v-if="detalleActual.habilitacion.fecha_entrega">
                  Entregado: <strong>{{ formatearFechaHora(detalleActual.habilitacion.fecha_entrega) }}</strong>
                </span>
              </div>
            </div>

            <button
              type="button"
              @click="modalDetalleAbierto = false"
              class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 shrink-0"
            >
              ✕
            </button>
          </div>
          <!-- Banner si el informe ya cuenta con PDF firmado -->
          <div
            v-if="detalleActual.habilitacion.estado === 'FIRMADO' || detalleActual.habilitacion.ruta_pdf_firmado"
            class="p-3.5 rounded-xl bg-teal-50/80 border border-teal-200 dark:bg-teal-950/30 dark:border-teal-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
          >
            <div class="text-xs">
              <p class="font-bold text-teal-800 dark:text-teal-300">
                Documento Firmado Disponible
              </p>
              <p class="text-teal-700 dark:text-teal-400 text-[11px]">
                Subido el:
                <strong>{{ formatearFechaHora(detalleActual.habilitacion.fecha_subida_firmado) }}</strong>
              </p>
            </div>
            <button
              type="button"
              :disabled="abriendoPdfId === detalleActual.habilitacion.id_habilitacion"
              @click="verPdfFirmado(detalleActual.habilitacion.id_habilitacion)"
              class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-teal-600 text-white text-xs font-semibold hover:bg-teal-700 disabled:opacity-50 shrink-0"
            >
              {{
                abriendoPdfId === detalleActual.habilitacion.id_habilitacion
                  ? 'Abriendo PDF...'
                  : 'Visualizar PDF Firmado'
              }}
            </button>
          </div>

          <!-- Metadatos de Presentación, Indicaciones y Revisión Anterior -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200/80 dark:border-gray-800">
              <span class="text-[11px] text-gray-400 block">Presentado por / Responsable</span>
              <p class="font-semibold text-gray-800 dark:text-gray-200 mt-0.5">
                {{ docenteElaboraInforme }}
              </p>
              <p v-if="detalleActual.habilitacion.informe?.fecha_presentacion" class="text-[11px] text-gray-500 mt-0.5">
                Fecha presentación: {{ detalleActual.habilitacion.informe.fecha_presentacion }} • Avance Global:
                <strong>{{ detalleActual.habilitacion.informe.porcentaje_avance_global ?? 0 }}%</strong>
              </p>
            </div>

            <div class="p-3 rounded-xl bg-blue-50/50 dark:bg-blue-950/20 border border-blue-100 dark:border-blue-900/40">
              <span class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold block">
                Indicaciones al Habilitar
              </span>
              <p class="text-gray-700 dark:text-gray-300 mt-0.5">
                {{ detalleActual.habilitacion.indicaciones_habilitacion || 'Sin indicaciones adicionales' }}
              </p>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/70 dark:border-amber-900/40">
              <span class="text-[11px] text-amber-700 dark:text-amber-400 font-semibold block">
                Historial / Última Observación de Revisión
              </span>
              <p class="text-gray-700 dark:text-gray-300 mt-0.5">
                {{ detalleActual.habilitacion.observaciones_revision || 'Sin observaciones previas' }}
              </p>
              <p v-if="detalleActual.habilitacion.fecha_revision" class="text-[10px] text-gray-400 mt-0.5">
                Revisado por {{ detalleActual.habilitacion.revisado_por }} el {{ formatearFechaHora(detalleActual.habilitacion.fecha_revision) }}
              </p>
            </div>
          </div>

          <!-- Aviso si no se llenó -->
          <div
            v-if="detalleActual.habilitacion.estado === 'NO_LLENADO' && detalleActual.habilitacion.porcentaje_llenado === 0"
            class="p-4 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 dark:bg-red-950/40 dark:border-red-900 dark:text-red-300"
          >
            <strong>No se ha llenado:</strong> La fecha límite venció sin que el equipo registrara información en este formato. Puedes volver a habilitarlo si autorizas una ampliación de plazo.
          </div>

          <!-- =============================================================== -->
          <!-- 1. CAMPOS DE LA PLANTILLA (SISTEMA Y MANUALES LLENADOS)         -->
          <!-- =============================================================== -->
          <div v-if="camposIndividualesDetalle.length > 0" class="space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">
              1. Campos y Secciones Redactadas del Informe
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div
                v-for="campo in camposIndividualesDetalle"
                :key="campo.id_campo_plantilla"
                :class="[
                  'p-3.5 rounded-xl border bg-gray-50/50 dark:bg-gray-800/30',
                  campo.tipo_origen === 'MANUAL'
                    ? 'border-indigo-200/80 dark:border-indigo-900/50 md:col-span-2'
                    : 'border-gray-200 dark:border-gray-800',
                ]"
              >
                <div class="flex items-center justify-between gap-2 mb-1.5">
                  <span class="text-xs font-bold text-gray-800 dark:text-gray-200">
                    {{ campo.etiqueta_campo }}
                    <span v-if="campo.es_requerido" class="text-red-500">*</span>
                  </span>
                  <span
                    class="text-[10px] font-mono px-2 py-0.5 rounded font-semibold shrink-0"
                    :class="
                      campo.tipo_origen === 'MANUAL'
                        ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'
                        : 'bg-gray-200/70 text-gray-600 dark:bg-gray-700 dark:text-gray-300'
                    "
                  >
                    {{ campo.tipo_origen }}
                  </span>
                </div>

                <p v-if="campo.valor" class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-line leading-relaxed">
                  {{ campo.valor }}
                </p>
                <p v-else class="text-xs italic text-red-500">
                  Sin información registrada
                </p>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- 2. NAVEGACIÓN Y MATRICES OPERATIVAS LLENADAS                    -->
          <!-- =============================================================== -->
          <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
              <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                2. Detalle Operativo Registrado (Planificado vs. Real)
              </h4>

              <div class="flex flex-wrap gap-1.5">
                <button
                  type="button"
                  @click="seccionDetalleActiva = 'TODAS'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'TODAS'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Ver Todo
                </button>
                <button
                  type="button"
                  @click="seccionDetalleActiva = 'actividades'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'actividades'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Actividades ({{ actividadesAgrupadas.length }})
                </button>
                <button
                  v-if="detalleActual.datos_operativos.actividades_docentes?.length > 0"
                  type="button"
                  @click="seccionDetalleActiva = 'docentes'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'docentes'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Docentes ({{ detalleActual.datos_operativos.actividades_docentes.length }})
                </button>
                <button
                  type="button"
                  @click="seccionDetalleActiva = 'estudiantes'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'estudiantes'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Estudiantes ({{ detalleActual.datos_operativos.asistencia_estudiantes?.length || 0 }})
                </button>
                <button
                  type="button"
                  @click="seccionDetalleActiva = 'beneficiarios'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'beneficiarios'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Beneficiarios ({{ resumenBeneficiarios.totalPersonas }})
                </button>
                <button
                  type="button"
                  @click="seccionDetalleActiva = 'evidencias'"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors',
                    seccionDetalleActiva === 'evidencias'
                      ? 'bg-brand-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300',
                  ]"
                >
                  Evidencias ({{ detalleActual.datos_operativos.evidencias?.length || 0 }})
                </button>
              </div>
            </div>

            <!-- ============================================================= -->
            <!-- A. ACTIVIDADES AGRUPADAS CON SUBACTIVIDADES (PLANIF. VS REAL) -->
            <!-- ============================================================= -->
            <div
              v-if="seccionDetalleActiva === 'TODAS' || seccionDetalleActiva === 'actividades'"
              class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden"
            >
              <div class="bg-gray-50 dark:bg-gray-800/70 px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
                <div>
                  <h5 class="text-xs font-bold text-gray-800 dark:text-gray-200">
                    Matriz de Actividades y Subactividades (Planificado vs. Real)
                  </h5>
                  <p class="text-[11px] text-gray-500">
                    {{ resumenActividades.totalActividades }} actividades ({{ resumenActividades.concluidas }} concluidas) •
                    {{ resumenActividades.totalSubactividades }} subactividades registradas
                  </p>
                </div>

                <!-- Totales Comparativos Planificado vs Real -->
                <div class="flex flex-wrap gap-2 text-[11px]">
                  <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    Horas Planif.: <strong>{{ resumenActividades.horasPlanificadas }}h</strong> |
                    Reales: <strong class="text-brand-600 dark:text-brand-400">{{ resumenActividades.horasEjecutadas }}h</strong>
                  </span>
                  <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    Presup. Real UTLVTE: <strong>${{ resumenActividades.presupuestoUtlvte.toFixed(2) }}</strong> +
                    Benef.: <strong>${{ resumenActividades.presupuestoBeneficiario.toFixed(2) }}</strong> =
                    <strong class="text-emerald-600 dark:text-emerald-400">${{ resumenActividades.presupuestoTotal.toFixed(2) }}</strong>
                  </span>
                </div>
              </div>

              <div v-if="actividadesAgrupadas.length === 0" class="p-4 text-xs text-gray-400 italic">
                No se registraron actividades ejecutadas en este informe.
              </div>

              <div v-else class="divide-y divide-gray-200 dark:divide-gray-800">
                <div
                  v-for="(grupo, gIdx) in actividadesAgrupadas"
                  :key="grupo.id_actividades"
                  class="p-4 bg-white dark:bg-gray-950/40 space-y-3"
                >
                  <!-- CABECERA DE LA ACTIVIDAD PRINCIPAL -->
                  <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                    <div class="space-y-1 max-w-3xl">
                      <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-brand-600 text-white text-[10px] font-bold">
                          ACTIVIDAD #{{ gIdx + 1 }}
                        </span>
                        <span
                          v-if="grupo.actividad_info?.detalle_anio"
                          class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-[10px] font-semibold"
                        >
                          {{ grupo.actividad_info.detalle_anio }}
                        </span>
                        <span
                          v-if="grupo.actividad_info?.responsables"
                          class="text-[11px] text-gray-500"
                        >
                          Resp. Planif.: <strong>{{ grupo.actividad_info.responsables }}</strong>
                        </span>
                        <span
                          v-if="grupo.subactividades.length > 0"
                          class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 text-[10px] font-semibold"
                        >
                          {{ grupo.subactividades.length }} Subactividad(es)
                        </span>
                      </div>

                      <p class="text-xs font-bold text-gray-900 dark:text-white leading-snug">
                        {{ grupo.actividad_info?.nom_actividad || `Actividad #${grupo.id_actividades}` }}
                      </p>
                    </div>

                    <!-- Estado y Porcentaje de la Actividad Principal -->
                    <div v-if="grupo.principal" class="flex items-center gap-2 shrink-0">
                      <span
                        class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                        :class="badgeCumplimiento(grupo.principal.estado_cumplimiento)"
                      >
                        {{ grupo.principal.estado_cumplimiento || 'PENDIENTE' }}
                      </span>
                      <div class="text-right">
                        <span class="text-xs font-bold text-brand-600 dark:text-brand-400">
                          {{ Number(grupo.principal.porcentaje_cumplimiento || 0) }}%
                        </span>
                        <div class="w-20 h-1.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden mt-0.5">
                          <div
                            class="h-full rounded-full"
                            :class="colorBarraProgreso(Number(grupo.principal.porcentaje_cumplimiento || 0))"
                            :style="{ width: `${Math.min(100, Number(grupo.principal.porcentaje_cumplimiento || 0))}%` }"
                          ></div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- CUADRO COMPARATIVO PLANIFICADO VS REAL DE LA ACTIVIDAD PRINCIPAL -->
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                    <!-- Fechas Planificado vs Real -->
                    <div class="p-2.5 rounded-lg border border-gray-200/80 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60">
                      <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Fechas (Planif. vs Real)</span>
                      <p class="text-[11px] text-gray-500">
                        Planif.: <strong class="text-gray-700 dark:text-gray-300">{{ grupo.actividad_info?.fecha_desde || 'N/D' }}</strong> al
                        <strong class="text-gray-700 dark:text-gray-300">{{ grupo.actividad_info?.fecha_hasta || 'N/D' }}</strong>
                      </p>
                      <p class="text-[11px] text-brand-700 dark:text-brand-400 mt-0.5">
                        Real: <strong>{{ grupo.principal?.fecha_inicio_real || 'N/D' }}</strong> al
                        <strong>{{ grupo.principal?.fecha_fin_real || 'N/D' }}</strong>
                      </p>
                    </div>

                    <!-- Horas Planificado vs Real -->
                    <div class="p-2.5 rounded-lg border border-gray-200/80 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60">
                      <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Horas (Planif. vs Real)</span>
                      <p class="text-[11px] text-gray-500">
                        Planificadas: <strong class="text-gray-700 dark:text-gray-300">{{ grupo.actividad_info?.horas ?? 0 }} horas</strong>
                      </p>
                      <p class="text-[11px] text-brand-700 dark:text-brand-400 mt-0.5">
                        Ejecutadas (Real): <strong>{{ grupo.principal?.horas_ejecutadas ?? 0 }} horas</strong>
                      </p>
                    </div>

                    <!-- Presupuesto Real Ejecutado -->
                    <div class="p-2.5 rounded-lg border border-gray-200/80 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60">
                      <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Presupuesto Real Ejecutado</span>
                      <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        UTLVTE: <strong>${{ Number(grupo.principal?.presupuesto_real_utlvte || 0).toFixed(2) }}</strong> •
                        Benef.: <strong>${{ Number(grupo.principal?.presupuesto_real_beneficiario || 0).toFixed(2) }}</strong>
                      </p>
                      <p class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                        Total Real: ${{ Number(grupo.principal?.presupuesto_real_total || 0).toFixed(2) }}
                      </p>
                    </div>

                    <!-- Observaciones y Responsable Real -->
                    <div class="p-2.5 rounded-lg border border-gray-200/80 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60">
                      <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Observaciones / Ejecución</span>
                      <p class="text-[11px] text-gray-700 dark:text-gray-300">
                        {{ grupo.principal?.observaciones || 'Sin observaciones' }}
                      </p>
                      <p v-if="grupo.principal?.responsable_ejecucion" class="text-[10px] text-gray-400 mt-0.5">
                        Ejecutor: {{ grupo.principal.responsable_ejecucion }}
                      </p>
                    </div>
                  </div>

                  <!-- SUBACTIVIDADES AGRUPADAS DE ESTA ACTIVIDAD -->
                  <div
                    v-if="grupo.subactividades.length > 0"
                    class="ml-2 sm:ml-5 pl-3 border-l-2 border-indigo-300 dark:border-indigo-700 space-y-2"
                  >
                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">
                      Subactividades Ejecutadas ({{ grupo.subactividades.length }})
                    </p>

                    <div class="overflow-x-auto rounded-lg border border-indigo-100 dark:border-indigo-900/50">
                      <table class="min-w-full divide-y divide-indigo-100 dark:divide-indigo-900/50 text-[11px]">
                        <thead class="bg-indigo-50/60 dark:bg-indigo-950/30">
                          <tr>
                            <th class="px-2.5 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">Subactividad</th>
                            <th class="px-2.5 py-2 text-left font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">Planificado (Fechas / Hrs)</th>
                            <th class="px-2.5 py-2 text-left font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">Real Ejecutado (Fechas / Hrs)</th>
                            <th class="px-2.5 py-2 text-right font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">Presup. Real (UTLVTE / Benef / Total)</th>
                            <th class="px-2.5 py-2 text-center font-semibold text-gray-600 dark:text-gray-300">Cumplimiento</th>
                            <th class="px-2.5 py-2 text-left font-semibold text-gray-600 dark:text-gray-300">Observaciones</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900/40">
                          <tr v-for="(sub, sIdx) in grupo.subactividades" :key="sub.id_informe_act_seg || sIdx">
                            <td class="px-2.5 py-2 text-gray-800 dark:text-gray-200 font-medium max-w-xs">
                              <span class="text-indigo-600 font-bold mr-1">{{ gIdx + 1 }}.{{ sIdx + 1 }}</span>
                              {{ sub.invi_subactividades?.nom_sub_actv || `Subactividad #${sub.id_subactividad}` }}
                            </td>
                            <td class="px-2.5 py-2 text-gray-500 whitespace-nowrap">
                              <div>{{ sub.invi_subactividades?.fecha_desde || 'N/D' }} al {{ sub.invi_subactividades?.fecha_hasta || 'N/D' }}</div>
                              <div class="font-semibold text-gray-700 dark:text-gray-300">
                                {{ sub.invi_subactividades?.horas ?? 0 }} hrs planif.
                              </div>
                            </td>
                            <td class="px-2.5 py-2 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                              <div>{{ sub.fecha_inicio_real || 'N/D' }} al {{ sub.fecha_fin_real || 'N/D' }}</div>
                              <div class="font-bold text-brand-600 dark:text-brand-400">
                                {{ sub.horas_ejecutadas ?? 0 }} hrs reales
                              </div>
                            </td>
                            <td class="px-2.5 py-2 text-right whitespace-nowrap">
                              <div class="text-gray-500">
                                U: ${{ Number(sub.presupuesto_real_utlvte || 0).toFixed(2) }} |
                                B: ${{ Number(sub.presupuesto_real_beneficiario || 0).toFixed(2) }}
                              </div>
                              <div class="font-bold text-emerald-600 dark:text-emerald-400">
                                Total: ${{ Number(sub.presupuesto_real_total || 0).toFixed(2) }}
                              </div>
                            </td>
                            <td class="px-2.5 py-2 text-center whitespace-nowrap">
                              <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold block mb-0.5"
                                :class="badgeCumplimiento(sub.estado_cumplimiento)"
                              >
                                {{ sub.estado_cumplimiento || 'PENDIENTE' }}
                              </span>
                              <span class="font-bold text-gray-700 dark:text-gray-300">
                                {{ Number(sub.porcentaje_cumplimiento || 0) }}%
                              </span>
                            </td>
                            <td class="px-2.5 py-2 text-gray-600 dark:text-gray-300">
                              {{ sub.observaciones || 'Sin observaciones' }}
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- ============================================================= -->
            <!-- B. SEGUIMIENTO SEMANAL DE DOCENTES (SI EXISTE)                -->
            <!-- ============================================================= -->
            <div
              v-if="
                (seccionDetalleActiva === 'TODAS' || seccionDetalleActiva === 'docentes') &&
                (detalleActual.datos_operativos.actividades_docentes?.length || seccionDetalleActiva === 'docentes')
              "
              class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden"
            >
              <div class="bg-gray-50 dark:bg-gray-800/70 px-4 py-2.5 border-b border-gray-200 dark:border-gray-800">
                <h5 class="text-xs font-bold text-gray-700 dark:text-gray-200">
                  Seguimiento Semanal de Docentes ({{ detalleActual.datos_operativos.actividades_docentes?.length || 0 }})
                </h5>
              </div>

              <div v-if="!detalleActual.datos_operativos.actividades_docentes?.length" class="p-4 text-xs text-gray-400 italic">
                No se registraron actividades semanales de docentes en este informe.
              </div>

              <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                  <thead class="bg-gray-50/50 dark:bg-gray-900">
                    <tr>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-20">Semana</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Docente</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Actividad</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-20">Horas</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Actividades Realizadas / Observaciones</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr v-for="(docAct, idx) in detalleActual.datos_operativos.actividades_docentes" :key="docAct.id || idx">
                      <td class="px-3 py-2.5 text-center font-bold text-gray-700 dark:text-gray-200">
                        Sem. {{ docAct.numero_semana || '-' }}
                      </td>
                      <td class="px-3 py-2.5 text-gray-800 dark:text-gray-200">
                        <p class="font-semibold">{{ nombrePersona(docAct.docentes, docAct.ci_docente || docAct.CIInfPer) }}</p>
                        <span class="text-[10px] text-gray-400">CI: {{ docAct.docentes?.CIInfPer || docAct.ci_docente || docAct.CIInfPer }}</span>
                      </td>
                      <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300">
                        {{ docAct.invi_actividades?.nom_actividad || `Actividad #${docAct.id_actividades || ''}` }}
                      </td>
                      <td class="px-3 py-2.5 text-center font-semibold text-gray-700 dark:text-gray-300">
                        {{ docAct.horas_dedicadas ?? docAct.horas ?? '-' }}
                      </td>
                      <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300 whitespace-pre-line">
                        {{ docAct.descripcion_actividades || docAct.observaciones || '-' }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- ============================================================= -->
            <!-- C. ASISTENCIA Y PARTICIPACIÓN DE ESTUDIANTES                  -->
            <!-- ============================================================= -->
            <div
              v-if="seccionDetalleActiva === 'TODAS' || seccionDetalleActiva === 'estudiantes'"
              class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden"
            >
              <div class="bg-gray-50 dark:bg-gray-800/70 px-4 py-2.5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <h5 class="text-xs font-bold text-gray-700 dark:text-gray-200">
                  Asistencia y Participación de Estudiantes ({{ detalleActual.datos_operativos.asistencia_estudiantes?.length || 0 }})
                </h5>
              </div>

              <div v-if="!detalleActual.datos_operativos.asistencia_estudiantes?.length" class="p-4 text-xs text-gray-400 italic">
                No se registró asistencia de estudiantes en este informe.
              </div>

              <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                  <thead class="bg-gray-50/50 dark:bg-gray-900">
                    <tr>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500 w-10">#</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500 w-28">Cédula</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Estudiante</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-24">Asistió</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-24">Hrs Asign.</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-24">Hrs Cumpl.</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-28">Fecha Reg.</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500 w-28">Evaluación</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Observaciones</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr
                      v-for="(est, idx) in detalleActual.datos_operativos.asistencia_estudiantes"
                      :key="est.id_infor_asis_est || idx"
                    >
                      <td class="px-3 py-2.5 text-gray-500">{{ idx + 1 }}</td>
                      <td class="px-3 py-2.5 font-mono text-gray-600 dark:text-gray-400">
                        {{ est.CIInfPer || est.estudiantes?.CIInfPer || '-' }}
                      </td>
                      <td class="px-3 py-2.5 text-gray-800 dark:text-gray-200">
                        <p class="font-semibold">{{ nombrePersona(est.estudiantes, est.CIInfPer) }}</p>
                        <span v-if="est.estudiantes?.mailInst" class="text-[10px] text-gray-400">
                          {{ est.estudiantes.mailInst }}
                        </span>
                      </td>
                      <td class="px-3 py-2.5 text-center">
                        <span
                          class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                          :class="
                            Number(est.asistio_sesion) === 1
                              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400'
                              : 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-400'
                          "
                        >
                          {{ Number(est.asistio_sesion) === 1 ? 'Sí asistió' : 'No asistió' }}
                        </span>
                      </td>
                      <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">
                        {{ est.horas_asignadas ?? 0 }}
                      </td>
                      <td class="px-3 py-2.5 text-center font-bold text-brand-600 dark:text-brand-400">
                        {{ est.horas_cumplidas ?? 0 }}
                      </td>
                      <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-400">
                        {{ est.fecha_registro || '-' }}
                      </td>
                      <td class="px-3 py-2.5 text-center">
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                          {{ est.estado_evaluacion || 'PENDIENTE' }}
                        </span>
                      </td>
                      <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                        {{ est.observaciones || '-' }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- ============================================================= -->
            <!-- D. REGISTRO DETALLADO DE BENEFICIARIOS                        -->
            <!-- ============================================================= -->
            <div
              v-if="seccionDetalleActiva === 'TODAS' || seccionDetalleActiva === 'beneficiarios'"
              class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden"
            >
              <div class="bg-gray-50 dark:bg-gray-800/70 px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2">
                <h5 class="text-xs font-bold text-gray-700 dark:text-gray-200">
                  Registro Detallado de Beneficiarios ({{ detalleActual.datos_operativos.beneficiarios?.length || 0 }} filas / {{ resumenBeneficiarios.totalPersonas }} personas)
                </h5>

                <div v-if="detalleActual.datos_operativos.beneficiarios?.length" class="flex flex-wrap gap-1.5 text-[11px]">
                  <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 font-semibold">
                    Directos: {{ resumenBeneficiarios.directos }}
                  </span>
                  <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 font-semibold">
                    Indirectos: {{ resumenBeneficiarios.indirectos }}
                  </span>
                  <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    Masc.: <strong>{{ resumenBeneficiarios.masculino }}</strong> • Fem.: <strong>{{ resumenBeneficiarios.femenino }}</strong>
                  </span>
                  <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    Discapacidad: <strong>{{ resumenBeneficiarios.conDiscapacidad }}</strong> • Mov. Humana: <strong>{{ resumenBeneficiarios.movilidadHumana }}</strong>
                  </span>
                </div>
              </div>

              <div v-if="!detalleActual.datos_operativos.beneficiarios?.length" class="p-4 text-xs text-gray-400 italic">
                No se registraron beneficiarios en este informe.
              </div>

              <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                  <thead class="bg-gray-50/50 dark:bg-gray-900">
                    <tr>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">#</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Tipo</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Beneficiario / Cédula</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Demografía</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Inclusión</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Ubicación (Prov / Cantón / Parr)</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Grupo / Comunidad</th>
                      <th class="px-3 py-2 text-center font-semibold text-gray-500">Cant.</th>
                      <th class="px-3 py-2 text-left font-semibold text-gray-500">Beneficio Generado</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr
                      v-for="(ben, idx) in detalleActual.datos_operativos.beneficiarios"
                      :key="ben.id_informe_beneficiarios || idx"
                    >
                      <td class="px-3 py-2.5 text-gray-500 align-top">{{ idx + 1 }}</td>
                      <td class="px-3 py-2.5 align-top">
                        <span
                          class="px-2 py-0.5 rounded text-[10px] font-bold"
                          :class="
                            ben.tipo_beneficiario === 'DIRECTO'
                              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400'
                              : 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400'
                          "
                        >
                          {{ ben.tipo_beneficiario || 'DIRECTO' }}
                        </span>
                      </td>
                      <td class="px-3 py-2.5 align-top">
                        <p class="font-semibold text-gray-800 dark:text-gray-200">
                          {{ ben.nombres_apellidos || 'Grupo / Sin nombre individual' }}
                        </p>
                        <span v-if="ben.cedula_identidad" class="text-[11px] font-mono text-gray-400">
                          CI: {{ ben.cedula_identidad }}
                        </span>
                      </td>
                      <td class="px-3 py-2.5 text-[11px] text-gray-700 dark:text-gray-300 align-top">
                        <div>{{ ben.sexo || '-' }} <span v-if="ben.edad">• {{ ben.edad }} años</span></div>
                        <div class="text-gray-500">{{ ben.pueblo_nacionalidad || '-' }}</div>
                      </td>
                      <td class="px-3 py-2.5 text-[11px] text-gray-600 dark:text-gray-300 align-top">
                        <div>
                          Discapacidad:
                          <strong>{{ Number(ben.tiene_discapacidad) === 1 ? (ben.tipo_grado_discapacidad || 'Sí') : 'No' }}</strong>
                        </div>
                        <div>
                          Mov. Humana: <strong>{{ Number(ben.movilidad_humana) === 1 ? 'Sí' : 'No' }}</strong>
                        </div>
                      </td>
                      <td class="px-3 py-2.5 text-[11px] text-gray-700 dark:text-gray-300 align-top">
                        {{ ubicacionBeneficiario(ben) }}
                      </td>
                      <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300 align-top">
                        {{ ben.grupo_comunidad_entidad || '-' }}
                      </td>
                      <td class="px-3 py-2.5 text-center font-bold text-brand-600 dark:text-brand-400 align-top">
                        {{ ben.cantidad_personas ?? 1 }}
                      </td>
                      <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300 align-top">
                        {{ ben.beneficio_generado || '-' }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- ============================================================= -->
            <!-- E. GALERÍA DE EVIDENCIAS FOTOGRÁFICAS Y DOCUMENTALES          -->
            <!-- ============================================================= -->
            <div
              v-if="seccionDetalleActiva === 'TODAS' || seccionDetalleActiva === 'evidencias'"
              class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden"
            >
              <div class="bg-gray-50 dark:bg-gray-800/70 px-4 py-2.5 border-b border-gray-200 dark:border-gray-800">
                <h5 class="text-xs font-bold text-gray-700 dark:text-gray-200">
                  Evidencias Fotográficas y Documentales ({{ detalleActual.datos_operativos.evidencias?.length || 0 }})
                </h5>
              </div>

              <div v-if="!detalleActual.datos_operativos.evidencias?.length" class="p-4 text-xs text-gray-400 italic">
                No se adjuntaron evidencias fotográficas o documentales.
              </div>

              <div v-else class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                  v-for="(ev, idx) in detalleActual.datos_operativos.evidencias"
                  :key="ev.id || idx"
                  class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden flex flex-col justify-between"
                >
                  <div class="bg-gray-100 dark:bg-gray-800 h-48 flex items-center justify-center overflow-hidden relative">
                    <!-- Cargando blob autenticado -->
                    <div v-if="cargandoBlobsEvidencias && !blobsEvidencias[ev.id]" class="text-center space-y-1.5">
                      <span class="inline-block animate-spin h-5 w-5 border-2 border-brand-500 border-t-transparent rounded-full"></span>
                      <p class="text-[11px] text-gray-400">Cargando archivo...</p>
                    </div>

                    <!-- Vista previa de IMAGEN -->
                    <button
                      v-else-if="ev.tipo_archivo === 'IMAGEN' && blobsEvidencias[ev.id]"
                      type="button"
                      @click="abrirEvidenciaEnNuevaPestana(ev)"
                      class="w-full h-full block group cursor-pointer"
                      title="Clic para abrir imagen en tamaño completo"
                    >
                      <img
                        :src="blobsEvidencias[ev.id]"
                        :alt="ev.descripcion_pie_foto || 'Evidencia fotográfica'"
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                      />
                    </button>

                    <!-- PDF / DOCUMENTO o fallback -->
                    <div v-else class="p-4 text-center space-y-2">
                      <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-indigo-100 text-indigo-700">
                        {{ ev.tipo_archivo || 'DOCUMENTO' }}
                      </span>
                      <p class="text-xs text-gray-600 dark:text-gray-300 break-all px-2">
                        {{ ev.nombre_archivo || ev.ruta_archivo?.split('/').pop() }}
                      </p>
                      <button
                        type="button"
                        @click="abrirEvidenciaEnNuevaPestana(ev)"
                        class="inline-block px-3 py-1.5 rounded-lg bg-brand-600 text-white text-[11px] font-semibold hover:bg-brand-700"
                      >
                        Abrir / Descargar
                      </button>
                    </div>
                  </div>

                  <div class="p-3 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2 text-[11px] text-gray-500">
                      <span>Fecha Impronta:</span>
                      <strong class="text-gray-700 dark:text-gray-300">
                        {{ formatearFechaHora(ev.fecha_impronta_foto) }}
                      </strong>
                    </div>

                    <p class="text-gray-800 dark:text-gray-200 font-medium">
                      {{ ev.descripcion_pie_foto || 'Sin descripción / pie de foto' }}
                    </p>

                    <div v-if="ev.coordenadas_lat_lng" class="pt-1 flex items-center justify-between text-[11px]">
                      <span class="text-gray-400">GPS: {{ ev.coordenadas_lat_lng }}</span>
                      <a
                        :href="`https://www.google.com/maps?q=${encodeURIComponent(ev.coordenadas_lat_lng)}`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-brand-600 hover:underline font-semibold"
                      >
                        Ver en mapa
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- =============================================================== -->
          <!-- 3. PANEL DE DICTAMEN / REVISIÓN                                 -->
          <!-- =============================================================== -->
          <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200">
              Dictamen de Revisión del Informe
            </h4>

            <div>
              <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">
                Observaciones de revisión (obligatorio si devuelve el informe):
              </label>
              <textarea
                v-model="formRevision.observaciones_revision"
                rows="3"
                placeholder="Escribe aquí las correcciones requeridas o notas de aprobación..."
                class="w-full rounded-lg border border-gray-300 bg-white p-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
              ></textarea>
            </div>

            <div class="max-w-xs">
              <label class="block text-[11px] font-medium text-gray-500 mb-1">
                Nueva fecha límite (opcional al devolver):
              </label>
              <input
                v-model="formRevision.nueva_fecha_limite"
                type="datetime-local"
                class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"
              />
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-end gap-2.5">
              <button
                type="button"
                :disabled="guardando"
                @click="enviarDictamen('DEVOLVER')"
                class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold disabled:opacity-50"
              >
                Devolver con Observaciones
              </button>

              <button
                type="button"
                :disabled="guardando"
                @click="enviarDictamen('APROBAR')"
                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold disabled:opacity-50"
              >
                Aprobar (Proyecto Listo para Imprimir y Firmar)
              </button>
            </div>
          </div>
        </div>
      </template>
    </Modal>
    <!-- ===================================================================== -->
    <!-- MODAL 3: CONFIRMAR ELIMINACIÓN DE ASIGNACIÓN NO LLENADA               -->
    <!-- ===================================================================== -->
    <Modal v-if="modalEliminarAbierto" @close="modalEliminarAbierto = false">
      <template #body>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-4">
          <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-950/60 dark:text-red-400 font-bold text-sm">
              !
            </div>
            <div>
              <h3 class="text-base font-bold text-gray-800 dark:text-white">
                Eliminar Asignación Sin Llenar
              </h3>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                ¿Estás seguro de eliminar <strong>{{ itemAEliminar?.titulo }}</strong>
                del proyecto <strong>{{ itemAEliminar?.proyecto }}</strong>?
              </p>
              <p class="text-[11px] text-red-600 dark:text-red-400 mt-2">
                Esta acción solo se permite porque el formato no tiene información registrada.
              </p>
            </div>
          </div>

          <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">
            <button
              type="button"
              :disabled="eliminando"
              @click="modalEliminarAbierto = false"
              class="h-9 px-4 rounded-lg border border-gray-300 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
            >
              Cancelar
            </button>
            <button
              type="button"
              :disabled="eliminando"
              @click="ejecutarEliminacion"
              class="h-9 px-4 rounded-lg bg-red-600 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50"
            >
              {{ eliminando ? 'Eliminando...' : 'Sí, Eliminar' }}
            </button>
          </div>
        </div>
      </template>
    </Modal>
  </div>
</template>

<script>
import API from "@/assets/js/services/axios";
import debounce from "lodash.debounce";
import Modal from "@/components/Modal/Modal.vue";
import { mostraralertas2 } from "@/assets/js/function/funciones";

export default {
  components: {
    Modal,
  },
  data() {
    return {
      baseUrl: "/vin/seguimiento",
      pestanaActiva: "proyectos",
      cargando: false,
      guardando: false,

      catalogos: {
        convocatorias: [],
        periodos: [],
        anios: [],
        mes_actual: new Date().getMonth() + 1,
        anio_actual: new Date().getFullYear(),
      },

      filtros: {
        search_query: "",
        id_convocatoria: "",
        idper: "",
        anio: "",
        mes: "",
      },

      proyectos: [],
      paginacionProyectos: { current_page: 1, last_page: 1 },

      entregasRevision: [],
      filtroEstadoRevision: "",
      paginacionRevision: { current_page: 1, last_page: 1 },

      // Modal Habilitar
      modalHabilitarAbierto: false,
      proyectoSeleccionado: null,
      formatoSeleccionado: null,
      formHabilitar: {
        id_proyecto_formato: null,
        mes: new Date().getMonth() + 1,
        anio: new Date().getFullYear(),
        idper: "",
        fecha_limite: "",
        indicaciones_habilitacion: "",
      },

      // Modal Revisión / Detalle
      modalDetalleAbierto: false,
      detalleActual: null,
      seccionDetalleActiva: "TODAS",
      blobsEvidencias: {},
      cargandoBlobsEvidencias: false,
      formRevision: {
        observaciones_revision: "",
        nueva_fecha_limite: "",
      },
      abriendoPdfId: null,
      meses: [
        { num: 1, nombre: "Enero" },
        { num: 2, nombre: "Febrero" },
        { num: 3, nombre: "Marzo" },
        { num: 4, nombre: "Abril" },
        { num: 5, nombre: "Mayo" },
        { num: 6, nombre: "Junio" },
        { num: 7, nombre: "Julio" },
        { num: 8, nombre: "Agosto" },
        { num: 9, nombre: "Septiembre" },
        { num: 10, nombre: "Octubre" },
        { num: 11, nombre: "Noviembre" },
        { num: 12, nombre: "Diciembre" },
      ],

      estadosFiltroRevision: [
        { valor: "", etiqueta: "Todos" },
        { valor: "ENTREGADO_REVISION", etiqueta: "Entregados para revisión" },
        { valor: "DEVUELTO_OBSERVACIONES", etiqueta: "Devueltos con observaciones" },
        { valor: "LISTO_IMPRIMIR", etiqueta: "Listos para imprimir y firmar" },
        { valor: "FIRMADO", etiqueta: "Firmados" },
        { valor: "NO_LLENADO", etiqueta: "No se ha llenado" },
        { valor: "HABILITADO", etiqueta: "Habilitados (en curso)" },
      ],
      modalEliminarAbierto: false,
      eliminando: false,
      itemAEliminar: null,
    };
  },
  computed: {
    etiquetaFiltroActivo() {
      const partes = [];
      if (this.filtros.mes) partes.push(this.nombreMes(this.filtros.mes));
      if (this.filtros.anio) partes.push(this.filtros.anio);
      if (this.filtros.idper) partes.push(`Periodo #${this.filtros.idper}`);
      return partes.length ? partes.join(" / ") : "General";
    },
    camposIndividualesDetalle() {
      const campos = this.detalleActual?.campos || [];
      return campos.filter((c) => c.columna_origen !== "*");
    },
    docenteElaboraInforme() {
      const ci = this.detalleActual?.habilitacion?.informe?.CIInfPer;
      if (!ci) return "No registrado";
      const integrantes = this.detalleActual?.habilitacion?.proyecto?.invi_detalle_integrante || [];
      const encontrado = integrantes.find((i) => String(i.ciinfper_doc) === String(ci));
      if (encontrado && encontrado.informacion_personal_d) {
        const nombre = this.nombrePersona(encontrado.informacion_personal_d, ci);
        const funcion = encontrado.funciones?.nombre_funcion;
        return funcion ? `${nombre} (${funcion})` : nombre;
      }
      return `CI: ${ci}`;
    },

    actividadesAgrupadas() {
      const filas = this.detalleActual?.datos_operativos?.actividades_seguimiento || [];
      const mapa = new Map();

      filas.forEach((item) => {
        const idAct = item.id_actividades;
        if (!mapa.has(idAct)) {
          mapa.set(idAct, {
            id_actividades: idAct,
            actividad_info: item.invi_actividades || null,
            principal: null,
            subactividades: [],
          });
        }

        const grupo = mapa.get(idAct);
        if (!grupo.actividad_info && item.invi_actividades) {
          grupo.actividad_info = item.invi_actividades;
        }

        if (item.id_subactividad === null || item.id_subactividad === undefined) {
          grupo.principal = item;
        } else {
          grupo.subactividades.push(item);
        }
      });

      return Array.from(mapa.values()).map((g) => {
        g.subactividades.sort((a, b) => Number(a.id_subactividad) - Number(b.id_subactividad));
        return g;
      });
    },

    resumenActividades() {
      const grupos = this.actividadesAgrupadas;
      let concluidas = 0;
      let totalSubactividades = 0;
      let horasPlanificadas = 0;
      let horasEjecutadas = 0;
      let presupuestoUtlvte = 0;
      let presupuestoBeneficiario = 0;
      let presupuestoTotal = 0;

      grupos.forEach((g) => {
        totalSubactividades += g.subactividades.length;
        horasPlanificadas += Number(g.actividad_info?.horas || 0);

        if (g.principal) {
          if (g.principal.estado_cumplimiento === "CONCLUIDA") concluidas++;
          horasEjecutadas += Number(g.principal.horas_ejecutadas || 0);
          presupuestoUtlvte += Number(g.principal.presupuesto_real_utlvte || 0);
          presupuestoBeneficiario += Number(g.principal.presupuesto_real_beneficiario || 0);
          presupuestoTotal += Number(g.principal.presupuesto_real_total || 0);
        } else {
          g.subactividades.forEach((sub) => {
            horasEjecutadas += Number(sub.horas_ejecutadas || 0);
            presupuestoUtlvte += Number(sub.presupuesto_real_utlvte || 0);
            presupuestoBeneficiario += Number(sub.presupuesto_real_beneficiario || 0);
            presupuestoTotal += Number(sub.presupuesto_real_total || 0);
          });
        }
      });

      return {
        totalActividades: grupos.length,
        concluidas,
        totalSubactividades,
        horasPlanificadas,
        horasEjecutadas,
        presupuestoUtlvte,
        presupuestoBeneficiario,
        presupuestoTotal,
      };
    },

    resumenBeneficiarios() {
      const lista = this.detalleActual?.datos_operativos?.beneficiarios || [];
      return lista.reduce(
        (acc, b) => {
          const cant = Number(b.cantidad_personas ?? 1);
          acc.totalPersonas += cant;
          if ((b.tipo_beneficiario || "DIRECTO") === "DIRECTO") {
            acc.directos += cant;
          } else {
            acc.indirectos += cant;
          }
          const sexo = (b.sexo || "").toUpperCase();
          if (sexo.startsWith("M")) acc.masculino += cant;
          if (sexo.startsWith("F")) acc.femenino += cant;
          if (Number(b.tiene_discapacidad) === 1) acc.conDiscapacidad += cant;
          if (Number(b.movilidad_humana) === 1) acc.movilidadHumana += cant;
          return acc;
        },
        {
          totalPersonas: 0,
          directos: 0,
          indirectos: 0,
          masculino: 0,
          femenino: 0,
          conDiscapacidad: 0,
          movilidadHumana: 0,
        }
      );
    },
  },
  created() {
    this.debouncedBuscar = debounce(() => {
      this.aplicarFiltros();
    }, 600);
  },
  async mounted() {
    await this.cargarCatalogos();
    await this.cargarProyectos(1);
  },
  beforeUnmount() {
    this.limpiarBlobsEvidencias();
  },
  methods: {
    
    async cargarCatalogos() {
      try {
        const res = await API.get(`${this.baseUrl}/catalogos`);
        this.catalogos = {
          convocatorias: res.data?.convocatorias || [],
          periodos: res.data?.periodos || [],
          anios: res.data?.anios || [],
          mes_actual: res.data?.mes_actual || new Date().getMonth() + 1,
          anio_actual: res.data?.anio_actual || new Date().getFullYear(),
        };
      } catch (error) {
        console.warn("Error cargando catálogos de seguimiento:", error);
      }
    },
    async verPdfFirmado(idHabilitacion) {
      this.abriendoPdfId = idHabilitacion;
      try {
        const resp = await API.get(`${this.baseUrl}/informes/${idHabilitacion}/pdf-firmado`, {
          responseType: "blob",
        });
        const pdfBlob = new Blob([resp.data], { type: "application/pdf" });
        const blobUrl = URL.createObjectURL(pdfBlob);
        window.open(blobUrl, "_blank", "noopener,noreferrer");

        setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
      } catch (error) {
        mostraralertas2(
          "No se pudo abrir el archivo PDF firmado o aún no ha sido cargado.",
          "error"
        );
      } finally {
        this.abriendoPdfId = null;
      }
    },
    cambiarPestana(tab) {
      this.pestanaActiva = tab;
      this.aplicarFiltros();
    },

    refrescarVista() {
      if (this.pestanaActiva === "proyectos") {
        this.cargarProyectos(this.paginacionProyectos.current_page);
      } else {
        this.cargarBandejaRevision(this.paginacionRevision.current_page);
      }
    },

    aplicarFiltros() {
      if (this.pestanaActiva === "proyectos") {
        this.cargarProyectos(1);
      } else {
        this.cargarBandejaRevision(1);
      }
    },

    async cargarProyectos(page = 1) {
      this.cargando = true;
      try {
        const params = {
          page,
          ...this.filtros,
        };
        const res = await API.get(`${this.baseUrl}/proyectos`, { params });
        console.log("Proyectos cargados:", res);
        this.proyectos = res.data?.data || [];
        this.paginacionProyectos = res.data?.pagination || { current_page: 1, last_page: 1 };
      } catch (error) {
        this.proyectos = [];
        mostraralertas2("No se pudieron cargar los proyectos aprobados.", "error");
      } finally {
        this.cargando = false;
      }
    },

    async cargarBandejaRevision(page = 1) {
      this.cargando = true;
      try {
        const params = {
          page,
          estado: this.filtroEstadoRevision || undefined,
          ...this.filtros,
        };
        const res = await API.get(`${this.baseUrl}/bandeja-revision`, { params });
        this.entregasRevision = res.data?.data || [];
        this.paginacionRevision = res.data?.pagination || { current_page: 1, last_page: 1 };
      } catch (error) {
        this.entregasRevision = [];
        mostraralertas2("No se pudo cargar la bandeja de revisión.", "error");
      } finally {
        this.cargando = false;
      }
    },

    filtrarPorEstadoRevision(estado) {
      this.filtroEstadoRevision = estado;
      this.cargarBandejaRevision(1);
    },

    abrirModalHabilitar(proyecto, formato) {
      this.proyectoSeleccionado = proyecto;
      this.formatoSeleccionado = formato;

      const manana = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000);
      const isoLocal = new Date(manana.getTime() - manana.getTimezoneOffset() * 60000)
        .toISOString()
        .slice(0, 16);

      this.formHabilitar = {
        id_proyecto_formato: formato.id_proyecto_formato,
        mes: this.filtros.mes || this.catalogos.mes_actual,
        anio: this.filtros.anio || this.catalogos.anio_actual,
        idper: this.filtros.idper || (this.catalogos.periodos[0]?.idper ?? ""),
        fecha_limite: isoLocal,
        indicaciones_habilitacion: "",
      };

      this.modalHabilitarAbierto = true;
    },

    async guardarHabilitacion() {
      this.guardando = true;
      try {
        const res = await API.post(`${this.baseUrl}/habilitar-informe`, this.formHabilitar);
        mostraralertas2(res.data?.mensaje || "Informe habilitado correctamente.", "success");
        this.modalHabilitarAbierto = false;
        this.refrescarVista();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo habilitar el informe.",
          "error"
        );
      } finally {
        this.guardando = false;
      }
    },

    async verDetalleInforme(idHabilitacion) {
      try {
        const res = await API.get(`${this.baseUrl}/informes/${idHabilitacion}`);
        this.detalleActual = res.data;
        console.log("Detalle del informe cargado:", res.data);
        this.seccionDetalleActiva = "TODAS";
        this.formRevision = {
          observaciones_revision: res.data?.habilitacion?.observaciones_revision || "",
          nueva_fecha_limite: "",
        };
        this.modalDetalleAbierto = true;
        await this.cargarBlobsEvidencias();
      } catch (error) {
        mostraralertas2("No se pudo cargar el detalle del informe.", "error");
      }
    },
    async cargarBlobsEvidencias() {
      const evidencias = this.detalleActual?.datos_operativos?.evidencias || [];
      if (!evidencias.length) return;

      this.cargandoBlobsEvidencias = true;
      try {
        await Promise.all(
          evidencias.map(async (ev) => {
            if (!ev.id) return;
            try {
              const endpoint = ev.url_archivo || `/vin/vinculacion/evidencias/${ev.id}/archivo`;
              const resp = await API.get(endpoint, { responseType: "blob" });
              const objectUrl = URL.createObjectURL(resp.data);
              this.blobsEvidencias = {
                ...this.blobsEvidencias,
                [ev.id]: objectUrl,
              };
            } catch (err) {
              console.warn(`No se pudo cargar el archivo de evidencia #${ev.id}:`, err);
            }
          })
        );
      } finally {
        this.cargandoBlobsEvidencias = false;
      }
    },

    async abrirEvidenciaEnNuevaPestana(ev) {
      try {
        let blobUrl = this.blobsEvidencias[ev.id];
        if (!blobUrl) {
          const endpoint = ev.url_archivo || `/vin/vinculacion/evidencias/${ev.id}/archivo`;
          const resp = await API.get(endpoint, { responseType: "blob" });
          blobUrl = URL.createObjectURL(resp.data);
          this.blobsEvidencias = {
            ...this.blobsEvidencias,
            [ev.id]: blobUrl,
          };
        }
        window.open(blobUrl, "_blank", "noopener,noreferrer");
      } catch (error) {
        mostraralertas2("No se pudo abrir el archivo de evidencia.", "error");
      }
    },

    limpiarBlobsEvidencias() {
      Object.values(this.blobsEvidencias).forEach((url) => {
        if (url) URL.revokeObjectURL(url);
      });
      this.blobsEvidencias = {};
    },

    cerrarModalDetalle() {
      this.modalDetalleAbierto = false;
      this.limpiarBlobsEvidencias();
    },

    textoActividad(actObj, fallbackId) {
      if (!actObj) return fallbackId ? `Actividad #${fallbackId}` : "Actividad sin especificar";
      return (
        actObj.nom_actividad ||
        actObj.actividad ||
        actObj.descripcion ||
        `Actividad #${actObj.id_actividad || fallbackId || ""}`
      );
    },
    badgeCumplimiento(estado) {
      if (estado === "CONCLUIDA") {
        return "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400";
      }
      if (estado === "EN_PROCESO") {
        return "bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400";
      }
      return "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400";
    },
    textoSubactividad(subObj, fallbackId) {
      if (!subObj) return fallbackId ? `Subactividad #${fallbackId}` : "-";
      return (
        subObj.nom_sub_actv ||
        subObj.subactividad ||
        subObj.descripcion ||
        `Subactividad #${subObj.id_subactividad || fallbackId || ""}`
      );
    },

    nombrePersona(personaObj, fallbackId) {
      if (!personaObj) return fallbackId || "No especificado";
      const completo = [
        personaObj.NombInfPer || personaObj.nombres,
        personaObj.ApellInfPer || personaObj.apellidos,
        personaObj.ApellMatInfPer,
      ]
        .filter(Boolean)
        .join(" ")
        .trim();
      return completo || fallbackId || "No especificado";
    },

    ubicacionBeneficiario(ben) {
      const prov = ben.provincia?.detalle || "";
      const cant = ben.canton?.detalle || "";
      const parr = ben.parroquia?.parroquia || "";
      const partes = [prov, cant, parr].filter(Boolean);
      return partes.length ? partes.join(" / ") : "No especificada";
    },

    totalBeneficiarioFila(ben) {
      if (ben.total_beneficiarios !== null && ben.total_beneficiarios !== undefined) {
        return ben.total_beneficiarios;
      }
      if (ben.total !== null && ben.total !== undefined) {
        return ben.total;
      }
      const h = Number(ben.hombres ?? ben.num_hombres ?? ben.beneficiarios_hombres ?? 0);
      const m = Number(ben.mujeres ?? ben.num_mujeres ?? ben.beneficiarios_mujeres ?? 0);
      return h + m;
    },

    urlEvidencia(ev) {
      if (ev.url_archivo) return ev.url_archivo;
      if (!ev.ruta_archivo) return "#";
      return `/storage/${ev.ruta_archivo}`;
    },

    async enviarDictamen(accion) {
      if (accion === "DEVOLVER" && !this.formRevision.observaciones_revision.trim()) {
        mostraralertas2("Ingresa las observaciones antes de devolver el informe.", "warning");
        return;
      }

      this.guardando = true;
      try {
        const idHab = this.detalleActual.habilitacion.id_habilitacion;
        const res = await API.post(`${this.baseUrl}/informes/${idHab}/revisar`, {
          accion,
          observaciones_revision: this.formRevision.observaciones_revision,
          nueva_fecha_limite: this.formRevision.nueva_fecha_limite || null,
        });

        mostraralertas2(res.data?.mensaje || "Revisión registrada.", "success");
        this.modalDetalleAbierto = false;
        this.refrescarVista();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "Error al registrar la revisión.",
          "error"
        );
      } finally {
        this.guardando = false;
      }
    },

    textoEstado(estado) {
      const mapa = {
        PENDIENTE: "Pendiente",
        HABILITADO: "Habilitado para llenar",
        ENTREGADO_REVISION: "Entregado para revisión",
        DEVUELTO_OBSERVACIONES: "Devuelto con observaciones",
        LISTO_IMPRIMIR: "Proyecto listo para imprimir y firmar",
        FIRMADO: "Firmado",
        NO_LLENADO: "No se ha llenado",
      };
      return mapa[estado] || estado || "Pendiente";
    },

    badgeEstado(estado) {
      const estilos = {
        PENDIENTE: "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400",
        HABILITADO: "bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300",
        ENTREGADO_REVISION: "bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300",
        DEVUELTO_OBSERVACIONES: "bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300",
        FIRMADO: "bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/60 dark:text-teal-300 dark:border-teal-800",
        LISTO_IMPRIMIR: "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300",
        NO_LLENADO: "bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300",
      };
      return estilos[estado] || estilos.PENDIENTE;
    },

    colorBarraProgreso(porcentaje) {
      if (porcentaje >= 100) return "bg-emerald-500";
      if (porcentaje >= 50) return "bg-brand-500";
      if (porcentaje > 0) return "bg-amber-500";
      return "bg-gray-300 dark:bg-gray-700";
    },

    nombreConvocatoria(conv) {
      if (!conv) return "Sin convocatoria";
      return conv.num_convocatoria || `Convocatoria #${conv.id_convocatoria}`;
    },

    nombrePeriodo(per) {
      if (!per) return "";
      return per.DescPerLec || per.periodo || per.nombre || `Periodo #${per.idper}`;
    },

    nombreMes(num) {
      const m = this.meses.find((item) => Number(item.num) === Number(num));
      return m ? m.nombre : `Mes ${num}`;
    },

    formatearFechaHora(fecha) {
      if (!fecha) return "No definida";
      return String(fecha).replace("T", " ").slice(0, 16);
    },
    confirmarEliminarAsignacion(proyecto, formato) {
      this.itemAEliminar = {
        tipo: "ASIGNACION",
        id: formato.id_proyecto_formato,
        titulo: `${formato.codigo_formato} - ${formato.nombre_formato}`,
        proyecto: proyecto.proyect_nombre,
      };
      this.modalEliminarAbierto = true;
    },

    confirmarEliminarHabilitacion(item) {
      const periodoTexto = item.mes
        ? ` (${this.nombreMes(item.mes)} ${item.anio || ""})`
        : item.anio
        ? ` (${item.anio})`
        : "";

      this.itemAEliminar = {
        tipo: "HABILITACION",
        id: item.id_habilitacion,
        titulo: `${item.plantilla?.codigo_formato || ""} - ${item.plantilla?.nombre_formato || "Informe"}${periodoTexto}`,
        proyecto: item.proyecto?.proyect_nombre || item.proyecto?.proyect_titulo || `Proyecto #${item.proyect_id}`,
      };
      this.modalEliminarAbierto = true;
    },

    async ejecutarEliminacion() {
      if (!this.itemAEliminar) return;

      this.eliminando = true;
      try {
        const endpoint =
          this.itemAEliminar.tipo === "ASIGNACION"
            ? `${this.baseUrl}/asignaciones/${this.itemAEliminar.id}`
            : `${this.baseUrl}/habilitaciones/${this.itemAEliminar.id}`;

        const res = await API.delete(endpoint);
        mostraralertas2(res.data?.mensaje || "Eliminado correctamente.", "success");
        this.modalEliminarAbierto = false;
        this.itemAEliminar = null;
        this.refrescarVista();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo eliminar la asignación.",
          "error"
        );
      } finally {
        this.eliminando = false;
      }
    },
  },
};
</script>