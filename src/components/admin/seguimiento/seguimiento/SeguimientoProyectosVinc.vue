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
                    <span
                      class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                      :class="badgeEstado(fmt.estado_llenado)"
                    >
                      {{ textoEstado(fmt.estado_llenado) }}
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
                  v-if="item.observaciones_revision"
                  class="text-[10px] text-gray-400 mt-1 max-w-[180px] truncate mx-auto"
                  :title="item.observaciones_revision"
                >
                  Obs: {{ item.observaciones_revision }}
                </p>
              </td>

              <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                <button
                  type="button"
                  @click="verDetalleInforme(item.id_habilitacion)"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700"
                >
                  Visualizar y Revisar
                </button>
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
    <Modal v-if="modalDetalleAbierto" @close="modalDetalleAbierto = false">
      <template #body>
        <div
          v-if="detalleActual"
          class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
        >
          <!-- Encabezado -->
          <div class="flex items-start justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
            <div>
              <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-brand-500/10 text-brand-600">
                  {{ detalleActual.habilitacion.plantilla?.codigo_formato }}
                </span>
                <span
                  class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                  :class="badgeEstado(detalleActual.habilitacion.estado)"
                >
                  {{ textoEstado(detalleActual.habilitacion.estado) }}
                </span>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                  Llenado: {{ detalleActual.habilitacion.porcentaje_llenado }}%
                </span>
              </div>
              <h3 class="text-base font-bold text-gray-800 dark:text-white mt-1.5">
                {{ detalleActual.habilitacion.plantilla?.nombre_formato }}
              </h3>
              <p class="text-xs text-gray-500">
                Proyecto: {{ detalleActual.habilitacion.proyecto?.proyect_nombre }}
              </p>
            </div>

            <button
              type="button"
              @click="modalDetalleAbierto = false"
              class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800"
            >
              ✕
            </button>
          </div>

          <!-- Aviso si no se llenó -->
          <div
            v-if="detalleActual.habilitacion.estado === 'NO_LLENADO' && detalleActual.habilitacion.porcentaje_llenado === 0"
            class="p-4 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 dark:bg-red-950/40 dark:border-red-900 dark:text-red-300"
          >
            <strong>No se ha llenado:</strong> La fecha límite venció sin que el equipo registrara información en este formato. Puedes volver a habilitarlo si autorizas una ampliación de plazo.
          </div>

          <!-- Campos Mapeados (SISTEMA y MANUAL) -->
          <div class="space-y-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">
              Contenido del Informe
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div
                v-for="campo in detalleActual.campos"
                :key="campo.id_campo_plantilla"
                class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30"
              >
                <div class="flex items-center justify-between mb-1">
                  <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                    {{ campo.etiqueta_campo }}
                  </span>
                  <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-gray-200/70 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                    {{ campo.tipo_origen }}
                  </span>
                </div>

                <p v-if="campo.columna_origen === '*'" class="text-[11px] text-indigo-600 dark:text-indigo-400 font-medium">
                  Ver matriz operativa detallada abajo ({{ campo.tabla_origen }})
                </p>
                <p v-else-if="campo.valor" class="text-xs text-gray-600 dark:text-gray-300 whitespace-pre-line">
                  {{ campo.valor }}
                </p>
                <p v-else class="text-xs italic text-red-500">
                  Sin información registrada
                </p>
              </div>
            </div>
          </div>

          <!-- Resumen de Matrices Operativas -->
          <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
            <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
              <p class="text-lg font-bold text-brand-600">
                {{ detalleActual.datos_operativos.actividades_seguimiento?.length || 0 }}
              </p>
              <p class="text-[11px] text-gray-500">Actividades Ejecutadas</p>
            </div>
            <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
              <p class="text-lg font-bold text-brand-600">
                {{ detalleActual.datos_operativos.actividades_docentes?.length || 0 }}
              </p>
              <p class="text-[11px] text-gray-500">Semanas Docentes</p>
            </div>
            <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
              <p class="text-lg font-bold text-brand-600">
                {{ detalleActual.datos_operativos.asistencia_estudiantes?.length || 0 }}
              </p>
              <p class="text-[11px] text-gray-500">Estudiantes Asistencia</p>
            </div>
            <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
              <p class="text-lg font-bold text-brand-600">
                {{ detalleActual.datos_operativos.beneficiarios?.length || 0 }}
              </p>
              <p class="text-[11px] text-gray-500">Beneficiarios</p>
            </div>
            <div class="p-3 rounded-xl border border-gray-200 dark:border-gray-800 text-center">
              <p class="text-lg font-bold text-brand-600">
                {{ detalleActual.datos_operativos.evidencias?.length || 0 }}
              </p>
              <p class="text-[11px] text-gray-500">Evidencias Fotográficas</p>
            </div>
          </div>

          <!-- Panel de Dictamen / Revisión -->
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
      formRevision: {
        observaciones_revision: "",
        nueva_fecha_limite: "",
      },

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
        { valor: "NO_LLENADO", etiqueta: "No se ha llenado" },
        { valor: "HABILITADO", etiqueta: "Habilitados (en curso)" },
      ],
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
        this.formRevision = {
          observaciones_revision: res.data?.habilitacion?.observaciones_revision || "",
          nueva_fecha_limite: "",
        };
        this.modalDetalleAbierto = true;
      } catch (error) {
        mostraralertas2("No se pudo cargar el detalle del informe.", "error");
      }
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
  },
};
</script>