<template>
  <div
    class="overflow-hidden rounded-2xl border border-gray-200 bg-white px-4 pb-5 pt-4 dark:border-gray-800 dark:bg-white/[0.03] sm:px-6"
  >
    <!-- CABECERA Y FILTROS -->
    <div class="flex flex-col gap-3 mb-5 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center flex-wrap">
        <!-- Buscador -->
        <div class="relative">
          <span class="absolute -translate-y-1/2 left-4 top-1/2 pointer-events-none">
            <svg
              class="fill-gray-500 dark:fill-gray-400"
              width="20"
              height="20"
              viewBox="0 0 20 20"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <path
                fill-rule="evenodd"
                clip-rule="evenodd"
                d="M3.04175 9.37363C3.04175 5.87693 5.87711 3.04199 9.37508 3.04199C12.8731 3.04199 15.7084 5.87693 15.7084 9.37363C15.7084 12.8703 12.8731 15.7053 9.37508 15.7053C5.87711 15.7053 3.04175 12.8703 3.04175 9.37363ZM9.37508 1.54199C5.04902 1.54199 1.54175 5.04817 1.54175 9.37363C1.54175 13.6991 5.04902 17.2053 9.37508 17.2053C11.2674 17.2053 13.003 16.5344 14.357 15.4176L17.177 18.238C17.4699 18.5309 17.9448 18.5309 18.2377 18.238C18.5306 17.9451 18.5306 17.4703 18.2377 17.1774L15.418 14.3573C16.5365 13.0033 17.2084 11.2669 17.2084 9.37363C17.2084 5.04817 13.7011 1.54199 9.37508 1.54199Z"
              />
            </svg>
          </span>
          <input
            type="text"
            placeholder="Buscar por nombre, código o resolución..."
            v-model="searchQuery"
            @input="debouncedFilter"
            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-200 bg-transparent py-2.5 pl-12 pr-4 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800 sm:w-[320px]"
          />
        </div>

        <!-- Filtro por Convocatoria -->
        <select
          v-model="filtroConvocatoria"
          @change="filterAndFetch"
          class="h-11 rounded-lg border border-gray-200 bg-white px-3.5 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
        >
          <option value="">Todas las convocatorias</option>
          <option
            v-for="conv in convocatorias"
            :key="conv.id_convocatoria"
            :value="conv.id_convocatoria"
          >
            {{ obtenerNombreConvocatoria(conv) }}
          </option>
        </select>

        <!-- Filtro por Estado -->
        <select
          v-model="filtroEstado"
          @change="filterAndFetch"
          class="h-11 rounded-lg border border-gray-200 bg-white px-3.5 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
        >
          <option value="">Todos los estados</option>
          <option value="APROBADO">Habilitados / Aprobados</option>
          <option value="INACTIVO">Deshabilitados</option>
        </select>
      </div>

      <!-- Botones de Acción Global -->
      <div class="flex items-center gap-2.5">
        <button
          type="button"
          @click="actualizar"
          title="Recargar listado"
          class="inline-flex items-center justify-center h-11 px-3.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]"
        >
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
            />
          </svg>
        </button>

        <button
          type="button"
          @click="abrirModalRegistro"
          class="inline-flex items-center gap-2 h-11 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Añadir Plantilla / Formato
        </button>
      </div>
    </div>

    <!-- TABLA PRINCIPAL -->
    <div
      class="max-w-full overflow-x-auto rounded-xl border border-gray-100 shadow-sm custom-scrollbar dark:border-gray-800"
    >
      <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
        <thead class="bg-gray-50/80 dark:bg-gray-900/60">
          <tr>
            <th class="py-3.5 px-4 text-left w-16">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">ID</p>
            </th>
            <th class="py-3.5 px-4 text-left">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Formato / Anexo
              </p>
            </th>
            <th class="py-3.5 px-4 text-left">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Convocatoria
              </p>
            </th>
            <th class="py-3.5 px-4 text-left">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Aprobación y Resolución
              </p>
            </th>
            <th class="py-3.5 px-4 text-center">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Campos / Proyectos
              </p>
            </th>
            <th class="py-3.5 px-4 text-center">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Estado
              </p>
            </th>
            <th class="py-3.5 px-4 text-right w-52">
              <p class="font-bold text-gray-500 text-xs tracking-wider uppercase dark:text-gray-400">
                Acciones
              </p>
            </th>
          </tr>
        </thead>

        <tbody class="divide-y divide-gray-100 bg-white dark:bg-gray-950 dark:divide-gray-800">
          <!-- Estado Cargando -->
          <tr v-if="cargando">
            <td class="px-5 py-12" colspan="7">
              <div class="flex flex-col justify-center items-center gap-3">
                <span class="animate-spin h-8 w-8 border-4 border-brand-500 border-t-transparent rounded-full"></span>
                <h3 class="text-gray-500 font-medium text-sm dark:text-gray-400">
                  Cargando plantillas y formatos...
                </h3>
              </div>
            </td>
          </tr>

          <!-- Estado Vacío -->
          <tr v-else-if="filteredarray.length === 0">
            <td class="px-5 py-12 text-center" colspan="7">
              <p class="text-sm font-medium text-gray-600 dark:text-gray-300">
                No se encontraron plantillas o formatos registrados.
              </p>
              <p class="text-xs text-gray-400 mt-1">
                Haz clic en "Añadir Plantilla / Formato" para configurar los anexos de una convocatoria.
              </p>
            </td>
          </tr>

          <!-- Filas de Datos -->
          <tr
            v-else
            v-for="post in filteredarray"
            :key="post.id_plantilla"
            class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors"
          >
            <!-- ID -->
            <td class="py-4 px-4 whitespace-nowrap align-top">
              <span class="text-gray-400 text-sm font-semibold dark:text-gray-500">
                #{{ post.id_plantilla }}
              </span>
            </td>

            <!-- Formato / Anexo -->
            <td class="py-4 px-4 align-top">
              <div class="flex items-center gap-2 flex-wrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-brand-500/10 text-brand-600 dark:text-brand-400"
                >
                  {{ post.codigo_formato }}
                </span>
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                >
                  v{{ post.version }}
                </span>
              </div>
              <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-white/90">
                {{ post.nombre_formato }}
              </p>
              <p class="mt-0.5 text-xs font-mono text-gray-400">
                Blade: {{ post.plantilla_blade }}
              </p>
            </td>

            <!-- Convocatoria -->
            <td class="py-4 px-4 align-top">
              <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                {{ obtenerNombreConvocatoria(post.convocatoria) }}
              </span>
            </td>

            <!-- Aprobación y Resolución -->
            <td class="py-4 px-4 align-top">
              <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                Res: {{ post.resolucion || 'Sin resolución registrada' }}
              </p>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Fecha: {{ formatearFecha(post.fecha_aprobacion) }}
              </p>
            </td>

            <!-- Campos / Proyectos Asignados -->
            <td class="py-4 px-4 align-top text-center">
              <div class="inline-flex flex-col items-center gap-1">
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
                  {{ post.total_campos || 0 }} campos
                  <span class="text-[11px] text-gray-400">
                    ({{ post.campos_sistema_count || 0 }} sist. / {{ post.campos_manual_count || 0 }} man.)
                  </span>
                </span>
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                >
                  {{ post.proyectos_asignados_count || 0 }} proyectos asignados
                </span>
              </div>
            </td>

            <!-- Estado -->
            <td class="py-4 px-4 whitespace-nowrap align-top text-center">
              <span
                v-if="esFormatoActivo(post.estado_aprobacion)"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Habilitado
              </span>
              <span
                v-else
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-400"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                Deshabilitado
              </span>
            </td>

            <!-- Acciones -->
            <td class="py-4 px-4 whitespace-nowrap align-top text-right">
              <div class="inline-flex items-center justify-end gap-1.5">
                <!-- Asignar a proyectos aprobados -->
                <button
                  type="button"
                  v-if="esFormatoActivo(post.estado_aprobacion)"
                  :disabled="botonCargando === `assign_${post.id_plantilla}`"
                  @click="asignarAProyectosAprobados(post)"
                  title="Asignar este formato a todos los proyectos aprobados de la convocatoria"
                  class="p-2 rounded-lg border border-indigo-200 bg-indigo-50/70 text-indigo-600 hover:bg-indigo-100 dark:border-indigo-800/60 dark:bg-indigo-950/40 dark:text-indigo-400 transition-colors disabled:opacity-50"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                  </svg>
                </button>

                <!-- Editar plantilla y sus campos -->
                <button
                  type="button"
                  @click="abrirModalEdicion(post.id_plantilla)"
                  title="Editar plantilla y gestionar campos"
                  class="p-2 rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition-colors"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                    />
                  </svg>
                </button>

                <!-- Deshabilitar / Habilitar -->
                <button
                  v-if="esFormatoActivo(post.estado_aprobacion)"
                  type="button"
                  @click="eliminar(post.id_plantilla, post.nombre_formato)"
                  title="Deshabilitar formato"
                  class="p-2 rounded-lg border border-red-200 bg-red-50/70 text-red-600 hover:bg-red-100 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-400 transition-colors"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"
                    />
                  </svg>
                </button>

                <button
                  v-else
                  type="button"
                  @click="habilitar(post.id_plantilla, post.nombre_formato)"
                  title="Habilitar formato"
                  class="p-2 rounded-lg border border-emerald-200 bg-emerald-50/70 text-emerald-600 hover:bg-emerald-100 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-400 transition-colors"
                >
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- PAGINACIÓN TAILWIND -->
    <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-3">
      <p class="text-xs text-gray-500 dark:text-gray-400">
        Mostrando página <span class="font-semibold text-gray-800 dark:text-white">{{ currentPage }}</span> de
        <span class="font-semibold text-gray-800 dark:text-white">{{ lastPage }}</span>
      </p>

      <div class="inline-flex items-center gap-2">
        <button
          type="button"
          @click="previousPage"
          :disabled="currentPage === 1 || cargando"
          class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
        >
          Anterior
        </button>
        <button
          type="button"
          @click="nextPage"
          :disabled="currentPage === lastPage || cargando"
          class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
        >
          Siguiente
        </button>
      </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL CREAR / EDITAR PLANTILLA Y CONSTRUCTOR DE CAMPOS                -->
    <!-- ===================================================================== -->
    <Modal v-if="modalAbierto" @close="cerrarModal">
      <template #body>
        <div
          class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
        >
          <!-- Encabezado del Modal -->
          <div class="flex items-start justify-between pb-4 mb-5 border-b border-gray-100 dark:border-gray-800">
            <div>
              <h3 class="text-lg font-bold text-gray-800 dark:text-white">
                {{ editandoId ? 'Editar Plantilla / Formato y Campos' : 'Registrar Nueva Plantilla / Formato' }}
              </h3>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Define la resolución de aprobación, la vista Blade y los campos dinámicos (SISTEMA o MANUAL).
              </p>
            </div>
            <button
              type="button"
              @click="cerrarModal"
              class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-800"
            >
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <form @submit.prevent="guardarPlantilla" class="space-y-6">
            <!-- SECCIÓN 1: METADATOS DEL FORMATO -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <!-- Convocatoria -->
              <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Convocatoria <span class="text-red-500">*</span>
                </label>
                <select
                  v-model="form.id_convocatoria"
                  required
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="" disabled>Seleccione una convocatoria...</option>
                  <option
                    v-for="conv in convocatorias"
                    :key="conv.id_convocatoria"
                    :value="conv.id_convocatoria"
                  >
                    {{ obtenerNombreConvocatoria(conv) }}
                  </option>
                </select>
              </div>

              <!-- Código de Formato -->
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Código del Anexo <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.codigo_formato"
                  type="text"
                  required
                  placeholder="Ej: ANEXO-08"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm uppercase text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>

              <!-- Nombre del Formato -->
              <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Nombre Oficial del Formato <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.nombre_formato"
                  type="text"
                  required
                  placeholder="Ej: Informe Semestral de Ejecución y Seguimiento"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>

              <!-- Versión -->
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Versión <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.version"
                  type="text"
                  required
                  placeholder="Ej: 1.0"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>

              <!-- Número de Resolución -->
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  N° de Resolución
                </label>
                <input
                  v-model="form.resolucion"
                  type="text"
                  placeholder="Ej: RES-OCS-UTLVTE-2026-014"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>

              <!-- Fecha de Aprobación -->
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Fecha de Aprobación
                </label>
                <input
                  v-model="form.fecha_aprobacion"
                  type="date"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>

              <!-- Estado de Aprobación -->
              <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Estado <span class="text-red-500">*</span>
                </label>
                <select
                  v-model="form.estado_aprobacion"
                  required
                  class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="APROBADO">Aprobado / Habilitado</option>
                  <option value="INACTIVO">Inactivo / Deshabilitado</option>
                </select>
              </div>

              <!-- Ruta Plantilla Blade -->
              <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                  Ruta Vista Blade para PDF <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.plantilla_blade"
                  type="text"
                  required
                  placeholder="Ej: pdf.anexos.anexo8_semestral"
                  class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 font-mono text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:text-white"
                />
              </div>
            </div>

            <!-- SECCIÓN 2: CARGA RÁPIDA DE PLANTILLA BASE (PRESETS WORD) -->
            <div
              class="p-3.5 rounded-xl bg-brand-50/60 dark:bg-brand-950/20 border border-brand-200/70 dark:border-brand-800/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
            >
              <div>
                <p class="text-xs font-bold text-brand-700 dark:text-brand-400">
                  Cargar estructura base de los Anexos institucionales
                </p>
                <p class="text-[11px] text-gray-600 dark:text-gray-400">
                  Precarga automáticamente los campos SISTEMA y MANUAL de Diagnóstico o Anexos 7 al 11 para luego personalizarlos.
                </p>
              </div>

              <div class="flex items-center gap-2">
                <select
                  v-model="presetSeleccionado"
                  class="h-9 rounded-lg border border-brand-300 bg-white px-2.5 text-xs text-gray-800 dark:border-brand-700 dark:bg-gray-800 dark:text-white"
                >
                  <option value="">Seleccionar plantilla base...</option>
                  <option v-for="(p, idx) in presets" :key="p.codigo_formato" :value="idx">
                    {{ p.codigo_formato }} - {{ p.nombre_formato }}
                  </option>
                </select>
                <button
                  type="button"
                  :disabled="presetSeleccionado === ''"
                  @click="aplicarPreset"
                  class="h-9 px-3 rounded-lg bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700 disabled:opacity-50"
                >
                  Cargar
                </button>
              </div>
            </div>

            <!-- SECCIÓN 3: CONSTRUCTOR DINÁMICO DE CAMPOS -->
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <div>
                  <h4 class="text-sm font-bold text-gray-800 dark:text-white">
                    Mapeo de Campos de la Plantilla ({{ form.campos.length }})
                  </h4>
                  <p class="text-xs text-gray-500 dark:text-gray-400">
                    <strong>SISTEMA:</strong> extrae datos automáticos de tablas/matrices. <strong>MANUAL:</strong> genera input para el docente.
                  </p>
                </div>

                <button
                  type="button"
                  @click="agregarCampo"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                >
                  + Agregar Campo
                </button>
              </div>

              <div class="space-y-2.5 max-h-[340px] overflow-y-auto pr-1 custom-scrollbar">
                <div
                  v-for="(campo, index) in form.campos"
                  :key="index"
                  class="p-3.5 rounded-xl border border-gray-200 bg-gray-50/60 dark:border-gray-800 dark:bg-gray-800/40 space-y-3"
                >
                  <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-500">
                      Campo #{{ index + 1 }}
                    </span>

                    <div class="flex items-center gap-1">
                      <button
                        type="button"
                        :disabled="index === 0"
                        @click="moverCampo(index, -1)"
                        title="Subir orden"
                        class="px-2 py-0.5 text-xs rounded border border-gray-300 bg-white disabled:opacity-40 dark:bg-gray-800 dark:border-gray-700"
                      >
                        ↑
                      </button>
                      <button
                        type="button"
                        :disabled="index === form.campos.length - 1"
                        @click="moverCampo(index, 1)"
                        title="Bajar orden"
                        class="px-2 py-0.5 text-xs rounded border border-gray-300 bg-white disabled:opacity-40 dark:bg-gray-800 dark:border-gray-700"
                      >
                        ↓
                      </button>
                      <button
                        type="button"
                        @click="quitarCampo(index)"
                        title="Eliminar campo"
                        class="px-2 py-0.5 text-xs rounded bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-950/60 dark:text-red-400"
                      >
                        Quitar
                      </button>
                    </div>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Etiqueta -->
                    <div class="md:col-span-4">
                      <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">
                        Etiqueta visible *
                      </label>
                      <input
                        v-model="campo.etiqueta_campo"
                        @input="sincronizarClave(campo)"
                        type="text"
                        required
                        placeholder="Ej: Justificación de Avance"
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                      />
                    </div>

                    <!-- Clave Variable Blade -->
                    <div class="md:col-span-3">
                      <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">
                        Variable Blade (clave) *
                      </label>
                      <input
                        v-model="campo.clave_campo"
                        type="text"
                        required
                        placeholder="justificacion_avance"
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                      />
                    </div>

                    <!-- Tipo Origen -->
                    <div class="md:col-span-2">
                      <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">
                        Origen *
                      </label>
                      <select
                        v-model="campo.tipo_origen"
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                      >
                        <option value="SISTEMA">SISTEMA</option>
                        <option value="MANUAL">MANUAL</option>
                      </select>
                    </div>

                    <!-- SI ES SISTEMA: Tabla y Columna -->
                    <template v-if="campo.tipo_origen === 'SISTEMA'">
                      <div class="md:col-span-3">
                        <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">
                          Tabla y Columna Origen
                        </label>
                        <select
                          v-model="campo.tabla_origen"
                          @change="campo.columna_origen = '*'"
                          class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white mb-1.5"
                        >
                          <option value="" disabled>Tabla...</option>
                          <option v-for="(info, tabla) in tablasSistema" :key="tabla" :value="tabla">
                            {{ info.label }}
                          </option>
                        </select>

                        <select
                          v-if="campo.tabla_origen && tablasSistema[campo.tabla_origen]"
                          v-model="campo.columna_origen"
                          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 font-mono text-[11px] text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                        >
                          <option
                            v-for="(colLabel, colName) in tablasSistema[campo.tabla_origen].columnas"
                            :key="colName"
                            :value="colName"
                          >
                            {{ colName }} - {{ colLabel }}
                          </option>
                        </select>
                      </div>
                    </template>

                    <!-- SI ES MANUAL: Tipo de Input y Requerido -->
                    <template v-else>
                      <div class="md:col-span-3 flex flex-col justify-between">
                        <div>
                          <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400 mb-1">
                            Tipo de Input
                          </label>
                          <select
                            v-model="campo.tipo_dato_input"
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                          >
                            <option value="text">Texto corto (text)</option>
                            <option value="textarea">Párrafo narrativo (textarea)</option>
                            <option value="number">Numérico (number)</option>
                            <option value="date">Fecha (date)</option>
                            <option value="tabla_dinamica">Tabla / Matriz editable</option>
                          </select>
                        </div>

                        <label class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] text-gray-600 dark:text-gray-300">
                          <input type="checkbox" v-model="campo.es_requerido" :true-value="1" :false-value="0" />
                          Campo obligatorio
                        </label>
                      </div>
                    </template>
                  </div>
                </div>
              </div>
            </div>

            <!-- OPCIONES DE ASIGNACIÓN Y PIE DE MODAL -->
            <div
              class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
            >
              <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                <input
                  type="checkbox"
                  v-model="form.asignar_automaticamente"
                  class="rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                />
                Asignar automáticamente a todos los proyectos aprobados de esta convocatoria
              </label>

              <div class="flex items-center justify-end gap-2.5">
                <button
                  type="button"
                  @click="cerrarModal"
                  class="h-10 px-4 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                >
                  Cancelar
                </button>
                <button
                  type="submit"
                  :disabled="guardando"
                  class="h-10 px-5 rounded-lg bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                >
                  {{ guardando ? 'Guardando...' : editandoId ? 'Actualizar Formato' : 'Guardar Formato' }}
                </button>
              </div>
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
import Modal from "@/components/Modal/Modal.vue";
import {
  mostraralertas2,
  eliminacion,
  confimarhabi,
} from "@/assets/js/function/funciones";

export default {
  components: {
    Modal,
  },
  data() {
    return {
      baseUrl: "/vin",
      cargando: false,
      guardando: false,
      botonCargando: null,

      filteredarray: [],
      searchQuery: "",
      filtroConvocatoria: "",
      filtroEstado: "",
      currentPage: 1,
      lastPage: 1,

      convocatorias: [],
      tablasSistema: {},
      presets: [],
      presetSeleccionado: "",

      modalAbierto: false,
      editandoId: null,
      form: this.obtenerFormularioInicial(),
    };
  },
  created() {
    this.debouncedFilter = debounce(() => {
      this.filterAndFetch();
    }, 700);
  },
  async mounted() {
    await Promise.all([this.cargarCatalogos(), this.GetData(1)]);
  },
  methods: {
    obtenerFormularioInicial() {
      return {
        id_convocatoria: "",
        codigo_formato: "",
        nombre_formato: "",
        version: "1.0",
        resolucion: "",
        fecha_aprobacion: new Date().toISOString().slice(0, 10),
        estado_aprobacion: "APROBADO",
        plantilla_blade: "pdf.anexos.",
        asignar_automaticamente: true,
        campos: [
          {
            etiqueta_campo: "Nombre del Proyecto",
            clave_campo: "proyect_nombre",
            tipo_origen: "SISTEMA",
            tabla_origen: "invi_proyectos",
            columna_origen: "proyect_nombre",
            tipo_dato_input: "text",
            es_requerido: 1,
          },
        ],
      };
    },

    async cargarCatalogos() {
      try {
        const res = await API.get(`${this.baseUrl}/plantillas-formatos/catalogos`);
        console.log("Catálogos de plantillas cargados:", res);
        this.convocatorias = res.data?.convocatorias || [];
        this.tablasSistema = res.data?.tablas_sistema || {};
        this.presets = res.data?.presets || [];
      } catch (error) {
        console.warn("Error al cargar catálogos de plantillas:", error);
      }
    },

    async GetData(page = 1, searchQuery = this.searchQuery) {
      this.cargando = true;
      try {
        const params = {
          page,
          search_query: searchQuery,
          id_convocatoria: this.filtroConvocatoria || undefined,
          estado_aprobacion: this.filtroEstado || undefined,
        };
        const response = await API.get(`${this.baseUrl}/plantillas-formatos`, { params });

        this.filteredarray = response.data?.data || [];
        const pagination = response.data?.pagination || {};
        this.currentPage = pagination.current_page || 1;
        this.lastPage = pagination.last_page || 1;
      } catch (error) {
        console.warn("Error al obtener plantillas:", error?.response?.data || error);
        this.filteredarray = [];
        this.currentPage = 1;
        this.lastPage = 1;
      } finally {
        this.cargando = false;
      }
    },

    filterAndFetch() {
      this.currentPage = 1;
      this.GetData(1, this.searchQuery);
    },

    nextPage() {
      if (this.currentPage < this.lastPage && !this.cargando) {
        this.GetData(this.currentPage + 1, this.searchQuery);
      }
    },

    previousPage() {
      if (this.currentPage > 1 && !this.cargando) {
        this.GetData(this.currentPage - 1, this.searchQuery);
      }
    },

    actualizar() {
      this.GetData(this.currentPage, this.searchQuery);
    },

    abrirModalRegistro() {
      this.editandoId = null;
      this.presetSeleccionado = "";
      this.form = this.obtenerFormularioInicial();
      if (this.convocatorias.length > 0) {
        this.form.id_convocatoria = this.convocatorias[0].id_convocatoria;
      }
      this.modalAbierto = true;
    },

    async abrirModalEdicion(idPlantilla) {
      try {
        const res = await API.get(`${this.baseUrl}/plantillas-formatos/${idPlantilla}`);
        const item = res.data?.data;
        if (!item) return;

        this.editandoId = item.id_plantilla;
        this.presetSeleccionado = "";
        this.form = {
          id_convocatoria: item.id_convocatoria,
          codigo_formato: item.codigo_formato,
          nombre_formato: item.nombre_formato,
          version: item.version,
          resolucion: item.resolucion || "",
          fecha_aprobacion: item.fecha_aprobacion ? String(item.fecha_aprobacion).slice(0, 10) : "",
          estado_aprobacion: item.estado_aprobacion || "APROBADO",
          plantilla_blade: item.plantilla_blade,
          asignar_automaticamente: false,
          campos: (item.invi_campos_plantilla || []).map((c) => ({
            id_campo_plantilla: c.id_campo_plantilla,
            etiqueta_campo: c.etiqueta_campo,
            clave_campo: c.clave_campo,
            tipo_origen: c.tipo_origen,
            tabla_origen: c.tabla_origen || "",
            columna_origen: c.columna_origen || "*",
            tipo_dato_input: c.tipo_dato_input || "textarea",
            es_requerido: c.es_requerido ? 1 : 0,
          })),
        };
        this.modalAbierto = true;
      } catch (error) {
        mostraralertas2("No se pudo cargar el detalle de la plantilla.", "error");
      }
    },

    cerrarModal() {
      this.modalAbierto = false;
      this.editandoId = null;
    },

    aplicarPreset() {
      if (this.presetSeleccionado === "") return;
      const preset = this.presets[this.presetSeleccionado];
      if (!preset) return;

      this.form.codigo_formato = preset.codigo_formato;
      this.form.nombre_formato = preset.nombre_formato;
      this.form.plantilla_blade = preset.plantilla_blade;
      this.form.campos = JSON.parse(JSON.stringify(preset.campos));
    },

    agregarCampo() {
      this.form.campos.push({
        etiqueta_campo: "",
        clave_campo: "",
        tipo_origen: "MANUAL",
        tabla_origen: "",
        columna_origen: "*",
        tipo_dato_input: "textarea",
        es_requerido: 1,
      });
    },

    quitarCampo(index) {
      if (this.form.campos.length <= 1) {
        mostraralertas2("La plantilla debe contener al menos un campo.", "warning");
        return;
      }
      this.form.campos.splice(index, 1);
    },

    moverCampo(index, direccion) {
      const nuevoIndex = index + direccion;
      if (nuevoIndex < 0 || nuevoIndex >= this.form.campos.length) return;
      const item = this.form.campos.splice(index, 1)[0];
      this.form.campos.splice(nuevoIndex, 0, item);
    },

    sincronizarClave(campo) {
      if (!campo.id_campo_plantilla) {
        campo.clave_campo = String(campo.etiqueta_campo || "")
          .toLowerCase()
          .normalize("NFD")
          .replace(/[\u0300-\u036f]/g, "")
          .replace(/[^a-z0-9]+/g, "_")
          .replace(/^_+|_+$/g, "");
      }
    },

    async guardarPlantilla() {
      if (this.form.campos.length === 0) {
        mostraralertas2("Agrega al menos un campo a la plantilla.", "warning");
        return;
      }

      this.guardando = true;
      try {
        const res = this.editandoId
          ? await API.put(`${this.baseUrl}/plantillas-formatos/${this.editandoId}`, this.form)
          : await API.post(`${this.baseUrl}/plantillas-formatos`, this.form);

        mostraralertas2(res.data?.mensaje || "Operación exitosa.", "success");
        this.cerrarModal();
        this.actualizar();
      } catch (error) {
        const msg =
          error?.response?.data?.mensaje ||
          "Error al guardar la plantilla. Verifica los campos obligatorios.";
        mostraralertas2(msg, "error");
      } finally {
        this.guardando = false;
      }
    },

    async asignarAProyectosAprobados(post) {
      this.botonCargando = `assign_${post.id_plantilla}`;
      try {
        const res = await API.post(
          `${this.baseUrl}/plantillas-formatos/${post.id_plantilla}/asignar-proyectos`
        );
        mostraralertas2(res.data?.mensaje || "Asignación completada.", "success");
        this.actualizar();
      } catch (error) {
        mostraralertas2(
          error?.response?.data?.mensaje || "No se pudo asignar el formato a los proyectos.",
          "error"
        );
      } finally {
        this.botonCargando = null;
      }
    },

    eliminar(id, nombre) {
      eliminacion(
        `${this.baseUrl}/inhabilitar_formato/`,
        id,
        "Deshabilitar registro",
        `¿Realmente desea deshabilitar el formato "${nombre}"?`,
        this.actualizar
      );
    },

    async habilitar(id, nombre) {
      await confimarhabi(
        `${this.baseUrl}/habilitar_formato/`,
        id,
        "Habilitar registro",
        `¿Desea habilitar el formato "${nombre}"?`,
        this.actualizar
      );
    },

    esFormatoActivo(estado) {
      return ["APROBADO", "ACTIVO", 1, "1", true].includes(estado);
    },

    obtenerNombreConvocatoria(conv) {
      if (!conv) return "Sin convocatoria";
      return (
        conv.num_convocatoria ||
        `Convocatoria #${conv.id_convocatoria}`
      );
    },

    formatearFecha(fecha) {
      if (!fecha) return "No definida";
      return String(fecha).slice(0, 10);
    },
  },
};
</script>