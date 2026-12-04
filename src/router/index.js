import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'
import DashUiView from '../views/DashUiView.vue'
import PeiAllView from '../views/Admin/Mantenimiento/Op_Pei/PeiAllView.vue'
import PlandneAllView from '../views/Admin/Mantenimiento/Op_PLANDE/PlandneAllView.vue'
import ProyectosView from '../views/Admin/Proyectos/Lista_Proyectos/ProyectosView.vue'
import Agenda_ODSAllView from '../views/Admin/Mantenimiento/Op_Agenda_ODS/Agenda_ODSAllView.vue'
import FormCatedraAllView from '../views/Admin/Formulario/Cátedra/Form_CatedraAllView.vue'
import FormGraduadosAllView from '../views/Admin/Formulario/Graduados/Form_GraduadosAllView.vue'
import PerfilAllView from '../views/Estudiante/Perfil/PerilAllView.vue'
import DocPerfilAllView from '../views/Docente/Perfil/DocPerfilAllView.vue'
import InscripcionCatedraAllView from '../views/Admin/Formulario/Cátedra/Inscripcion/Inscripcion_CatedraAllView.vue'
import ExamenCatedraAllView from '../views/Admin/Formulario/Cátedra/Examen/Examen_CatedraAllView.vue'
import DominioAcademicoAllView from '../views/Admin/Mantenimiento/Op_dominio_Aca/Dom_AcademicoAllView.vue'
import LinInvestigaAllView from '../views/Admin/Mantenimiento/Op_Lin_Inves/Lin_InvestigaAllView.vue'
import SubAreaUnescoAllView from '../views/Admin/Mantenimiento/Op_SubArea/SubAreaUnescoAllView.vue'
import ZonaPlanificacionAllView from '../views/Admin/Mantenimiento/Op_ZonaPlan/Zona_PlanificacionAllView.vue'
import EmpresaAllView from '../views/Admin/Mantenimiento/Op_Empresa/EmpresaAllView.vue'
import RolesEquipoAllView from '../views/Admin/Equipo/RolesEquipoAllView.vue'
import EquipoAllView from '../views/Admin/Equipo/EquipoAllView.vue'
import ResponsableVinAllView from '../views/Admin/Equipo/ResponsableVinAllView.vue'
import ConvocatoriaView from '../views/Admin/Proyectos/Convocatoria/ConvocatoriaView.vue'
import TipoProyectoView from '../views/Admin/Proyectos/Tipos_Proyect_Vinc/Tipo_Proyect_VincView.vue'
import NormativasView from '../views/Admin/Normativas/NormativasView.vue'
import Det_DepartView from '../views/Admin/Detalle_Departamento/Det_DepartView.vue'
import PerfilACTAllView from "../views/Admin/Perfil/PerfilAllView.vue";
import PlantillasFormatosView from "../views/Admin/Seguimiento/PlantillasFormato/PlantillasFormatosView.vue";
import SeguimientoProyectosVincView from "../views/Admin/Seguimiento/Vista_Seguimiento/SeguimientoProyectosVincView.vue";
import DocenteInformesProyectoView from "../views/Docente/Perfil/DocenteInformesProyectoView.vue";


const routes = [
  {
    path: '/', // CAMBIA ESTO (Antes era '/site-login')
    name: 'login',
    component: LoginView
  },
  {
    path: '/site-admin',
    name: 'site-admin',
    component: DashUiView
  },
  {
    path: '/site-admin/pei',
    name: 'site-admin-pei',
    component: PeiAllView
  },
  {
    path: '/site-admin/plandne',
    name: 'site-admin-plandne',
    component: PlandneAllView
  },
  {
    path: '/site-admin/proyectos',
    name: 'site-admin-proyectos',
    component: ProyectosView
  },
  {
    path: '/site-admin/agenda_ods',
    name: 'site-admin-agenda_ods',
    component: Agenda_ODSAllView
  },
  {
    path: '/site-admin/formulario_catedra',
    name: 'site-admin-formulario_catedra',
    component: FormCatedraAllView
  },
  { 
    path: '/site-admin/formulario_graduados',
    name: 'site-admin-formulario_graduados',
    component: FormGraduadosAllView
  },
  {
    path: '/site-admin/perfil',
    name: 'perfil',
    component: PerfilAllView
  },
  {
    path: '/site-admin/docperfil',
    name: 'docperfil',
    component: DocPerfilAllView
  },
  {
    path: '/site-admin/formulario_catedra/inscripcion',
    name: 'site-admin-formulario_catedra-inscripcion',
    component: InscripcionCatedraAllView
  },
  {
    path: '/site-admin/formulario_catedra/examen',
    name: 'site-admin-formulario_catedra-examen',
    component: ExamenCatedraAllView
  },
  {
    path: '/site-admin/dominio_academico',
    name: 'site-admin-dominio_academico',
    component: DominioAcademicoAllView
  },
  {
    path: '/site-admin/linea_investigacion',
    name: 'site-admin-linea_investigacion',
    component: LinInvestigaAllView
  },
  {
    path: '/site-admin/subarea_unesco',
    name: 'site-admin-subarea_unesco',
    component: SubAreaUnescoAllView
  },
  {
    path: '/site-admin/zona_planificacion',
    name: 'site-admin-zona_planificacion',
    component: ZonaPlanificacionAllView
  },
  { 
    path: '/site-admin/empresa',
    name: 'site-admin-empresa',
    component: EmpresaAllView
  },
  {
    path: '/site-admin/roles_equipo',
    name: 'site-admin-roles_equipo',
    component: RolesEquipoAllView
  },
  {
    path: '/site-admin/equipo',
    name: 'site-admin-equipo',
    component: EquipoAllView
  },
  {
    path: '/site-admin/responsables_vin',
    name: 'site-admin-responsables_vin',
    component: ResponsableVinAllView
  },
  {
    path: '/site-admin/proyectos/convocatoria', 
    name: 'site-admin-proyectos-convocatoria',  
    component: ConvocatoriaView   
  },
  {
    path: '/site-admin/proyectos/tipo_proyecto_vin', 
    name: 'site-admin-proyectos-tipo_proyecto_vin',  
    component: TipoProyectoView   
  },
  {
    path: '/site-admin/normativas', 
    name: 'site-admin-normativas',  
    component: NormativasView   
  },
  {
    path: '/site-admin/det_departamento', 
    name: 'site-admin-det_departamento',  
    component: Det_DepartView   
  },
  {
    path: "/site-admin/admperfil",
    name: "site-admin-admperfil",
    component: PerfilACTAllView,
  },
  {
    path: '/site-admin/plantillas_formatos',
    name: 'site-admin-plantillas_formatos',
    component: PlantillasFormatosView,
  },
  {
    path: '/site-admin/seguimiento_proyectos_vinc',
    name: 'site-admin-seguimiento_proyectos_vinc',
    component: SeguimientoProyectosVincView,
  },
  {
    path: '/site-admin/docinformesproyecto',
    name: 'site-admin-docinformesproyecto',
    component: DocenteInformesProyectoView,
  },
]

const router = createRouter({
  history: createWebHistory(process.env.BASE_URL),
  routes,
  linkActiveClass: 'active',
})

export default router
