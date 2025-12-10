<template>
  <nav class="downbar" role="navigation" aria-label="Navegación inferior móvil">
    <div class="downbar-inner">
      <div class="downbar-left" @click="$router.push('/dashboard')">
        <img src="@/assets/img/l1.png" alt="ONOXFRI" class="downbar-logo" />
        <span class="downbar-logo-text">ONOXFRI</span>
        <span v-if="displayName" class="downbar-user-name">{{ displayName }}</span>
      </div>

      <button
        type="button"
        class="downbar-menu-btn"
        @click="toggleMenu"
        aria-label="Abrir menú de secciones"
      >
        <svg viewBox="0 0 24 24" class="kebab-icon" aria-hidden="true">
          <circle cx="5" cy="12" r="2" />
          <circle cx="12" cy="12" r="2" />
          <circle cx="19" cy="12" r="2" />
        </svg>
      </button>
    </div>

    <transition name="downbar-menu-fade">
      <div v-if="showMenu" class="downbar-menu" role="menu">
        <router-link
          v-for="item in items"
          :key="item.id"
          :to="item.route"
          class="downbar-menu-item"
          :class="{ active: isActive(item.route) }"
          role="menuitem"
          @click="handleMenuClick"
        >
          <i :class="item.icon"></i>
          <span class="label">{{ item.label }}</span>
        </router-link>

        <div class="downbar-menu-divider"></div>

        <router-link
          to="/ayuda"
          class="downbar-menu-item"
          :class="{ active: isActive('/ayuda') }"
          role="menuitem"
          @click="handleMenuClick"
        >
          <i class="bi bi-question-circle-fill"></i>
          <span class="label">Ayuda</span>
        </router-link>

        <button
          type="button"
          class="downbar-menu-item logout-item"
          role="menuitem"
          @click="handleLogout"
        >
          <i class="bi bi-box-arrow-right"></i>
          <span class="label">Cerrar sesión</span>
        </button>
      </div>
    </transition>
  </nav>
</template>

<script setup>
import { computed, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import apiClient from '@/apiClient'

const route = useRoute()
const router = useRouter()
const isActive = (to) => route.path === to || route.path.startsWith(to + '/')

const empresaVisible = ref(false)
const showMenu = ref(false)
const currentUser = ref(null)

const computeEmpresaVisible = () => {
  try {
    const flag = localStorage.getItem('empresa_visible') === '1'
    const userRaw = localStorage.getItem('onoxfri_user')
    const user = userRaw ? JSON.parse(userRaw) : null
    const hasName = !!(user?.empresa_nombre)
    empresaVisible.value = !!(flag || hasName)
  } catch {
    empresaVisible.value = false
  }
}

const loadUserInfo = () => {
  try {
    const raw = localStorage.getItem('onoxfri_user')
    currentUser.value = raw ? JSON.parse(raw) : null
  } catch {
    currentUser.value = null
  }
}

const displayName = computed(() => {
  const u = currentUser.value
  if (!u) return ''
  if (u.name) return u.name
  if (u.username) return u.username
  if (u.email && typeof u.email === 'string') {
    const prefix = u.email.split('@')[0]
    return prefix || ''
  }
  return ''
})

const items = computed(() => {
  // Mismo orden que el Sidebar:
  // 1) Dashboard
  // 2) Operación principal: Inventario, Servicios, Pedidos, Caja
  // 3) Maestros: Clientes, Proveedores, Categorías, Empresas (condicional)
  // 4) Gestión y análisis: Suscripciones, Pagos, Reportes, Usuarios
  const base = [
    { id: 'dashboard', label: 'Dashboard', route: '/dashboard', icon: 'bi bi-grid-1x2-fill' },
    { id: 'inventario', label: 'Inventario', route: '/inventario', icon: 'bi bi-clipboard-check' },
    { id: 'servicios', label: 'Servicios', route: '/servicios', icon: 'bi bi-broadcast' },
    { id: 'pedidos', label: 'Pedidos', route: '/pedidos', icon: 'bi bi-bag-check' },
    { id: 'caja', label: 'Caja', route: '/caja', icon: 'bi bi-cash-coin' },
    { id: 'clientes', label: 'Clientes', route: '/clientes', icon: 'bi bi-people-fill' },
    { id: 'proveedores', label: 'Proveedores', route: '/proveedores', icon: 'bi bi-truck' },
    { id: 'categorias', label: 'Categorías', route: '/categorias', icon: 'bi bi-tags' },
  ]

  if (empresaVisible.value) {
    base.push({ id: 'empresas', label: 'Empresas', route: '/empresas', icon: 'bi bi-building' })
  }

  base.push(
    { id: 'suscripciones', label: 'Suscripciones', route: '/suscripciones', icon: 'bi bi-badge-hd' },
    { id: 'pagos', label: 'Pagos', route: '/pagos', icon: 'bi bi-credit-card' },
    { id: 'reportes', label: 'Reportes', route: '/reportes', icon: 'bi bi-graph-up' },
    { id: 'usuarios', label: 'Usuarios', route: '/usuarios', icon: 'bi bi-people' },
  )

  return base
})

const handleLogout = async () => {
  try {
    const logoutEndpoint = import.meta.env.VITE_LOGOUT_ENDPOINT || '/api/logout'
    try {
      await apiClient.post(logoutEndpoint)
    } catch (e) {
      console.warn('Error al llamar API de logout (mobile):', e)
    }

    try {
      localStorage.removeItem('onoxfri_token')
      localStorage.removeItem('onoxfri_user')
      localStorage.removeItem('onoxfri_role')
      localStorage.removeItem('onoxfri_token_exp')
      localStorage.removeItem('access_token')
      localStorage.removeItem('refresh_token')
      sessionStorage.clear()
    } catch {}

    showMenu.value = false
    await router.push('/')
    window.location.reload()
  } catch (error) {
    console.error('Error durante el logout móvil:', error)
  }
}

const toggleMenu = () => {
  showMenu.value = !showMenu.value
}

const handleMenuClick = () => {
  showMenu.value = false
}

onMounted(() => {
  loadUserInfo()
  computeEmpresaVisible()
  window.addEventListener('storage', computeEmpresaVisible)
})
</script>

<style scoped lang="scss">
.downbar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding-bottom: env(safe-area-inset-bottom);
  background: linear-gradient(135deg, rgba(75,0,130,0.97), rgba(138,43,226,0.97));
  border-top: 1px solid rgba(138, 43, 226, 0.35);
  display: none; /* hidden by default, enabled en mobile */
  z-index: 1050;
}

.downbar-inner {
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
}

.downbar-left {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
}

.downbar-logo {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  object-fit: contain;
  box-shadow: 0 0 12px rgba(0, 0, 0, 0.4);
}

.downbar-logo-text {
  font-family: 'Orbitron', monospace;
  font-size: 0.85rem;
  color: #ffffff;
  letter-spacing: 0.08em;
}

.downbar-user-name {
  font-family: 'Space Grotesk', sans-serif;
  font-size: 0.7rem;
  color: rgba(226, 232, 240, 0.9);
  opacity: 0.9;
}

.downbar-menu-btn {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.3);
  background: rgba(9, 9, 11, 0.25);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #f9fafb;
}

.downbar-menu-btn:active {
  transform: scale(0.95);
}

.kebab-icon {
  width: 20px;
  height: 20px;
  fill: currentColor;
}

.downbar-menu {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 60px;
  padding: 8px 10px 12px;
  background: rgba(10, 0, 25, 0.98);
  border-top: 1px solid rgba(148, 163, 184, 0.4);
  box-shadow: 0 -10px 30px rgba(15, 23, 42, 0.7);
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.downbar-menu-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 8px 4px;
  border-radius: 10px;
  text-decoration: none;
  color: rgba(226, 232, 240, 0.9);
  font-size: 0.7rem;
  background: rgba(15, 23, 42, 0.7);
  border: 1px solid transparent;

  i {
    font-size: 1.1rem;
  }

  .label {
    font-family: 'Space Grotesk', sans-serif;
    text-align: center;
    line-height: 1.1;
  }
}

.downbar-menu-item.active {
  color: #ffffff;
  border-color: rgba(129, 140, 248, 0.8);
  box-shadow: 0 0 15px rgba(79, 70, 229, 0.55);
}

.downbar-menu-divider {
  grid-column: 1 / -1;
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.6), transparent);
  margin: 4px 0;
}

.logout-item {
  background: rgba(127, 29, 29, 0.9);
  border-color: rgba(248, 113, 113, 0.8);
  color: #fee2e2;
}

.logout-item i {
  color: #fee2e2;
}

@media (max-width: 992px) {
  .downbar { 
    display: block;
  }
}

.downbar-menu-fade-enter-active,
.downbar-menu-fade-leave-active {
  transition: opacity 0.18s ease;
}

.downbar-menu-fade-enter-from,
.downbar-menu-fade-leave-to {
  opacity: 0;
}
</style>
