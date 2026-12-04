<template>
  <aside :class="[
    'fixed mt-16 flex flex-col lg:mt-0 top-0 px-5 left-0 bg-white dark:bg-gray-900 dark:border-gray-800 text-gray-900 h-screen transition-all duration-300 ease-in-out z-99999 border-r border-gray-200',
    {
      'lg:w-[290px]': isExpanded || isMobileOpen || isHovered,
      'lg:w-[90px]': !isExpanded && !isHovered,
      'translate-x-0 w-[290px]': isMobileOpen,
      '-translate-x-full': !isMobileOpen,
      'lg:translate-x-0': true,
    },
  ]" @mouseenter="!isExpanded && (isHovered = true)" @mouseleave="isHovered = false">
    <div :class="[
      'py-8 flex',
      !isExpanded && !isHovered ? 'lg:justify-center' : 'justify-start',
    ]">
      <router-link to="/site-admin">
        <img v-if="isExpanded || isHovered || isMobileOpen" class="dark:hidden" src="@/assets/img/logos.svg" alt="Logo"
          width="150" height="40" />
        <img v-if="isExpanded || isHovered || isMobileOpen" class="hidden dark:block" src="@/assets/img/logos.svg"
          alt="Logo" width="150" height="40" />
        <img v-else src="@/assets/img/logo-icon.svg" alt="Logo" width="32" height="32" />
      </router-link>
    </div>
    <div class="flex flex-col overflow-y-auto duration-300 ease-linear no-scrollbar">
      <nav class="mb-6">
        <div class="flex flex-col gap-4">
          <div v-for="(menuGroup, groupIndex) in menuGroups" :key="groupIndex">
            <h2 :class="[
              'mb-4 text-xs uppercase flex leading-[20px] text-gray-400',
              !isExpanded && !isHovered
                ? 'lg:justify-center'
                : 'justify-start',
            ]">
              <template v-if="isExpanded || isHovered || isMobileOpen">
                {{ menuGroup.title }}
              </template>
              <HorizontalDots v-else />
            </h2>
            <ul class="flex flex-col gap-4">
              <li v-for="(item, index) in menuGroup.items" :key="item.name">
                <button v-if="item.subItems" @click="toggleSubmenu(groupIndex, index)" :class="[
                  'menu-item group w-full',
                  {
                    'menu-item-active': isSubmenuOpen(groupIndex, index),
                    'menu-item-inactive': !isSubmenuOpen(groupIndex, index),
                  },
                  !isExpanded && !isHovered
                    ? 'lg:justify-center'
                    : 'lg:justify-start',
                ]">
                  <span :class="[
                    isSubmenuOpen(groupIndex, index)
                      ? 'menu-item-icon-active'
                      : 'menu-item-icon-inactive',
                  ]">
                    <component :is="item.icon" />
                  </span>
                  <span v-if="isExpanded || isHovered || isMobileOpen" class="menu-item-text">{{ item.name }}</span>
                  <ChevronDownIcon v-if="isExpanded || isHovered || isMobileOpen" :class="[
                    'ml-auto w-5 h-5 transition-transform duration-200',
                    {
                      'rotate-180 text-brand-500': isSubmenuOpen(
                        groupIndex,
                        index
                      ),
                    },
                  ]" />
                </button>
                <router-link v-else-if="item.path" :to="item.path" :class="[
                  'menu-item group',
                  {
                    'menu-item-active': isActive(item.path),
                    'menu-item-inactive': !isActive(item.path),
                  },
                ]">
                  <span :class="[
                    isActive(item.path)
                      ? 'menu-item-icon-active'
                      : 'menu-item-icon-inactive',
                  ]">
                    <component :is="item.icon" />
                  </span>
                  <span v-if="isExpanded || isHovered || isMobileOpen" class="menu-item-text">{{ item.name }}</span>
                </router-link>
                <transition @enter="startTransition" @after-enter="endTransition" @before-leave="startTransition"
                  @after-leave="endTransition">
                  <div v-show="isSubmenuOpen(groupIndex, index) &&
                    (isExpanded || isHovered || isMobileOpen)
                    ">
                    <ul class="mt-2 space-y-1 ml-9">
                      <li v-for="subItem in item.subItems" :key="subItem.name">
                        <router-link :to="subItem.path" :class="[
                          'menu-dropdown-item',
                          {
                            'menu-dropdown-item-active': isActive(
                              subItem.path
                            ),
                            'menu-dropdown-item-inactive': !isActive(
                              subItem.path
                            ),
                          },
                        ]">
                          {{ subItem.name }}
                          <span class="flex items-center gap-1 ml-auto">
                            <span v-if="subItem.new" :class="[
                              'menu-dropdown-badge',
                              {
                                'menu-dropdown-badge-active': isActive(
                                  subItem.path
                                ),
                                'menu-dropdown-badge-inactive': !isActive(
                                  subItem.path
                                ),
                              },
                            ]">
                              new
                            </span>
                            <span v-if="subItem.pro" :class="[
                              'menu-dropdown-badge',
                              {
                                'menu-dropdown-badge-active': isActive(
                                  subItem.path
                                ),
                                'menu-dropdown-badge-inactive': !isActive(
                                  subItem.path
                                ),
                              },
                            ]">
                              pro
                            </span>
                          </span>
                        </router-link>
                      </li>
                    </ul>
                  </div>
                </transition>
              </li>
            </ul>
          </div>
        </div>
      </nav>
      <SidebarWidget v-if="isExpanded || isHovered || isMobileOpen" />
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute } from "vue-router";
import API from "@/assets/js/services/axios";
import {
  GridIcon,
  CalenderIcon,
  UserCircleIcon,
  ChatIcon,
  MailIcon,
  DocsIcon,
  PieChartIcon,
  ChevronDownIcon,
  HorizontalDots,
  PageIcon,
  TableIcon,
  ListIcon,
  PlugInIcon,
  PlateIcon,
  MantenimientoIcon,
  MesaIcon,
  PedidosIcon,
  Ventas,
  FormularioIcon,
} from "../../icons";
import SidebarWidget from "./SidebarWidget.vue";
import BoxCubeIcon from "@/icons/BoxCubeIcon.vue";
import { useSidebar } from "@/composables/useSidebar";
import { useUsuario } from "@/composables/useUsuario";


const route = useRoute();

const { isExpanded, isMobileOpen, isHovered, openSubmenu } = useSidebar();
const { rolUsuario, idUsuario } = useUsuario();
const estudianteLlenoEncuesta = ref(false);
onMounted(async () => {
  // Solo consultamos si el usuario actual es un estudiante y posee su cédula asignada
  if (rolUsuario.value === 'est' && idUsuario.value) {
    try {
      const response = await API.get('/vin/getCatedraInscripcion', {
        params: { cedula: idUsuario.value }
      });
      // Asignamos el valor que retorna tu backend ('yaInscrito')
      estudianteLlenoEncuesta.value = !!response.data?.yaInscrito;
    } catch (error) {
      console.error("Error al validar inscripción del estudiante:", error);
      estudianteLlenoEncuesta.value = false;
    }
  }
});
const menuData = [
  {
    title: "Menu",
    items: [
      {
        icon: GridIcon,
        name: "Principal",
        path: "/site-admin",
      },
      {
        icon: MantenimientoIcon,
        name: "Mantenimiento",
        subItems: [
          { name: "PEI", path: "/site-admin/pei", pro: false, new: true },
          { name: "PLANDNE", path: "/site-admin/plandne", pro: false, new: true },
          { name: "Agenda ODS", path: "/site-admin/agenda_ods", pro: false, new: true },
          { name: "DOMINIOS ACADEMICOS", path: "/site-admin/dominio_academico", pro: false, new: true },
          { name: "LÍNEAS DE INVESTIGACIÓN", path: "/site-admin/linea_investigacion", pro: false, new: true },
          { name: "ÁREAS UNESCO", path: "/site-admin/subarea_unesco", pro: false, new: true },
          { name: "ZONAS DE PLANIFICACIÓN", path: "/site-admin/zona_planificacion", pro: false, new: true },
          { name: "Empresas Registradas", path: "/site-admin/empresa", pro: false, new: true},
        ],
      },
      {
        icon: FormularioIcon,
        name: "Formularios",
        subItems: [
          { name: "Formulario Graduados", path: "/site-admin/formulario_graduados", pro: false, new: true },
          { name: "Formulario Cátedra", path: "/site-admin/formulario_catedra", pro: false, new: true },
        ],
      },
      {
        icon: PlateIcon,
        name: "Proyectos",
        subItems: [
          { name: "Convocatorias", path: "/site-admin/proyectos/convocatoria", pro: false, new: true },
          { name: "Tipos de Proyectos de Vinculación", path: "/site-admin/proyectos/tipo_proyecto_vin", pro: false, new: true },
          { name: "Lista de Proyectos", path: "/site-admin/proyectos", pro: true, new: true },
        ],
      },
      {
        icon: UserCircleIcon,
        name: "Docente",
        subItems: [
          { name: "Mi Perfil", path: "/site-admin/docperfil", pro: false, new: true },
          { name: "Informes de Proyectos", path: "/site-admin/docinformesproyecto", pro: false, new: true },
        ],
      },
      {
        icon: UserCircleIcon,
        name: "Estudiante",
        subItems: [
          { name: "Mi Perfil", path: "/site-admin/perfil", pro: false, new: true },
          { name: "Exámen Cátedra", path: "/site-admin/formulario_catedra/examen", pro: false, new: true },
        ],
      },
      {
        icon: UserCircleIcon,
        name: "Departamento de Vinculación",
        subItems: [
          {name: "Normativas", path: "/site-admin/normativas", pro: false, new: true},
          {name: "Detalle de Departamentos", path: "/site-admin/det_departamento", pro: false, new: true},
          { name: "Roles del equipo de Vinculación", path: "/site-admin/roles_equipo", pro: false, new: true },
          { name: "Equipo de Trabajo", path: "/site-admin/equipo", pro: false, new: true },
          { name: "Responsables de Vinculación de Facultades", path: "/site-admin/responsables_vin", pro: false, new: true },
        ],
      },
      {
        icon: BoxCubeIcon,
        name: "Seguimiento",
        subItems: [
          { name: "Plantillas y Formatos", path: "/site-admin/plantillas_formatos", pro: false, new: true },
          { name: "Seguimiento de Proyectos", path: "/site-admin/seguimiento_proyectos_vinc", pro: false, new: true },
        ],
      },

    ],
  },
  {
    title: "Administración",
    items: [

      // ... Add other menu items here
    ],
  },
];

const menuGroups = computed(() => {
  const rol = rolUsuario.value;

  // Si es administrador (sa) o técnico (atics), devolvemos todo sin filtrar
  if (rol === 'sa' || rol === 'atics' || rol === 'avinc' || rol === 'sotics') {
    return menuData.map(group => ({
      ...group,
      items: group.items.filter(item => item.name !== "Estudiante" && item.name !== "Docente")
    })).filter(group => group.items.length > 0);
  }

  // REGLA 2: Lógica para los demás roles incluyendo el filtro dinámico para "est"
  return menuData.map(group => {
    // Clonamos los items para evitar mutaciones directas en el array original
    const filteredItems = group.items.filter(item => {
      if (rol === 'vinc') {
        // Solo permitimos "Proyectos" y "Principal"
        return item.name === "Proyectos" || item.name === "Principal";
      }
      
      if (rol === 'est') {
        // Solo permitimos el menú "Estudiante"
        return item.name === "Estudiante";
      }
      if (rol === 'D' || rol === 'A' || rol === 'TDO' || rol === 'T') {
        // Solo permitimos el menú "Docente"
        return item.name === "Docente";
      }
      
      return true;
    }).map(item => {
      // Si es estudiante, validamos los sub-ítems internos de "Estudiante"
      if (rol === 'est' && item.name === "Estudiante" && item.subItems) {
        return {
          ...item,
          subItems: item.subItems.filter(subItem => {
            // Si NO ha llenado la encuesta, ocultamos el sub-item "Exámen Cátedra"
            if (subItem.name === "Exámen Cátedra" || subItem.name === "Examen Cátedra") {
              return estudianteLlenoEncuesta.value;
            }
            return true;
          })
        };
      }
      return item;
    });

    return {
      ...group,
      items: filteredItems
    };
  }).filter(group => group.items.length > 0);
});
const isActive = (path) => route.path === path;

const toggleSubmenu = (groupIndex, itemIndex) => {
  const key = `${groupIndex}-${itemIndex}`;
  openSubmenu.value = openSubmenu.value === key ? null : key;
};

const isAnySubmenuRouteActive = computed(() => {
  return menuData.some((group) =>
    group.items.some(
      (item) =>
        item.subItems && item.subItems.some((subItem) => isActive(subItem.path))
    )
  );
});

const isSubmenuOpen = (groupIndex, itemIndex) => {
  const key = `${groupIndex}-${itemIndex}`;
  return (
    openSubmenu.value === key ||
    (isAnySubmenuRouteActive.value &&
      menuData[groupIndex].items[itemIndex].subItems?.some((subItem) =>
        isActive(subItem.path)
      ))
  );
};

const startTransition = (el) => {
  el.style.height = "auto";
  const height = el.scrollHeight;
  el.style.height = "0px";
  el.offsetHeight; // force reflow
  el.style.height = height + "px";
};

const endTransition = (el) => {
  el.style.height = "";
};
</script>
