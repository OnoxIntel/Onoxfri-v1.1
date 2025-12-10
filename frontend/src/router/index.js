import { createRouter, createWebHistory } from "vue-router";
import Landing from "../views/Landing.vue";
import Auth from "../views/Auth.vue";
import DashboardV2 from "../views/DashboardV2.vue";
import Empresas from "../views/Empresas.vue";
import Proveedores from "../views/Proveedores.vue";
import Servicios from "../views/Servicios.vue";
import InventarioV2 from "../views/InventarioV2.vue";
import Reportes from "../views/Reportes.vue";
import Usuarios from "../views/Usuarios.vue";
import Configuracion from "../views/Configuracion.vue";
import Pedidos from "../views/Pedidos.vue";
import Caja from "../views/Caja.vue";
import Categorias from "../views/Categorias.vue";
import NotFound from "../views/NotFound.vue";
import Clientes from "../views/Clientes.vue";
import Suscripciones from "../views/Suscripciones.vue";
import Pagos from "../views/Pagos.vue";

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: "/", name: "landing", component: Landing },
    { path: "/suscripciones", name: "suscripciones", component: Suscripciones, meta: { requiresAuth: true } },
    { path: "/pagos", name: "pagos", component: Pagos, meta: { requiresAuth: true } },
    { path: "/clientes", name: "clientes", component: Clientes, meta: { requiresAuth: true } },
    { path: "/auth", name: "auth", component: Auth },
    { path: "/dashboard", name: "dashboard", component: DashboardV2, meta: { requiresAuth: true, fullWidth: true } },
    { path: "/empresas", name: "empresas", component: Empresas, meta: { requiresAuth: true } },
    { path: "/proveedores", name: "proveedores", component: Proveedores, meta: { requiresAuth: true } },
    { path: "/servicios", name: "servicios", component: Servicios, meta: { requiresAuth: true } },
    { path: "/inventario", name: "inventario", component: InventarioV2, meta: { requiresAuth: true } },
    { path: "/pedidos", name: "pedidos", component: Pedidos, meta: { requiresAuth: true } },
    { path: "/caja", name: "caja", component: Caja, meta: { requiresAuth: true } },
    { path: "/categorias", name: "categorias", component: Categorias, meta: { requiresAuth: true } },
    { path: "/reportes", name: "reportes", component: Reportes, meta: { requiresAuth: true } },
    { path: "/usuarios", name: "usuarios", component: Usuarios, meta: { requiresAuth: true } },
    { path: "/ayuda", name: "ayuda", component: Configuracion, meta: { requiresAuth: true } },

    { path: "/:pathMatch(.*)*", name: "not-found", component: NotFound },
  ],
  scrollBehavior: (to, from, savedPosition) => {
    return { top: 0 };
  },
});

export default router;

// Simple auth guard based on localStorage token
router.beforeEach((to, from, next) => {
  if (to.name === 'auth') return next();
  if (to.meta?.requiresAuth) {
    let token = '';
    let expStr = '';
    try {
      token = localStorage.getItem('onoxfri_token') || '';
      expStr = localStorage.getItem('onoxfri_token_exp') || '';
    } catch {}

    const now = Date.now();
    const exp = Number(expStr || 0);
    const isExpired = !exp || now > exp;

    if (!token || isExpired) {
      try {
        localStorage.removeItem('onoxfri_token');
        localStorage.removeItem('onoxfri_user');
        localStorage.removeItem('onoxfri_token_exp');
      } catch {}
      return next({ name: 'auth' });
    }
  }
  next();
});
