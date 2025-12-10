<template>
  <div class="dashboard-container">

    <!-- Contenido principal (Sidebar ahora está en App.vue) -->
    <div class="main-content">
      <div class="dashboard-header">
        <div class="dashboard-title">
          <i class="fas fa-tachometer-alt"></i>
          Dashboard Principal
        </div>
        <div class="dashboard-actions">
          <button class="btn-ghost-futuristic" @click="refreshData">
            <i class="fas fa-sync-alt"></i>
            Actualizar
          </button>
          <button class="btn-futuristic" @click="showNotifications = true">
            <i class="fas fa-bell"></i>
            Notificaciones
          </button>
        </div>
      </div>

      <!-- Tarjetas de estadísticas -->
      <div class="dashboard-stats">
        <div class="stat-card">
          <div class="stat-value">{{ stats.totalProductos || 0 }}</div>
          <div class="stat-label">Servicios Totales</div>
        </div>

        <div class="stat-card">
          <div class="stat-value">{{ stats.stockBajo || 0 }}</div>
          <div class="stat-label">Stock Bajo</div>
        </div>

        <div class="stat-card">
          <div class="stat-value">{{ stats.totalEmpresas || 0 }}</div>
          <div class="stat-label">Empresas</div>
        </div>

        <div class="stat-card">
          <div class="stat-value">{{ stats.valorInventario || '$0' }}</div>
          <div class="stat-label">Valor Inventario</div>
        </div>
      </div>

      <!-- Gráficos y widgets -->
      <div class="dashboard-widgets">
        <!-- Información del usuario autenticado -->
        <div class="widget-card" v-if="currentUser">
          <div class="widget-header">
            <h3 class="widget-title">
              <i class="fas fa-user-circle"></i>
              Tu Sesión
            </h3>
          </div>
          <div class="widget-content">
            <div class="user-grid">
              <div class="user-field"><strong>Nombre:</strong> <span>{{ currentUser.name || currentUser.nombre || '—' }}</span></div>
              <div class="user-field"><strong>Email:</strong> <span>{{ currentUser.email }}</span></div>
              <div class="user-field"><strong>Rol:</strong> <span>{{ currentUser.role }} <span v-if="currentUser.role_id">(#{{ currentUser.role_id }})</span></span></div>
              <div class="user-field"><strong>Empresa ID:</strong> <span>{{ currentUser.empresa_id ?? '—' }}</span></div>
            </div>
          </div>
        </div>

        <!-- Gráfico de servicios por categoría -->
        <div class="widget-card">
          <div class="widget-header">
            <h3 class="widget-title">
              <i class="fas fa-chart-pie"></i>
              Servicios por Categoría
            </h3>
          </div>
          <div class="widget-content">
            <div v-if="categoriaData.length > 0" class="chart-container">
              <canvas ref="categoriaChart"></canvas>
            </div>
            <div v-else class="no-data">
              <i class="fas fa-chart-bar"></i>
              <p>No hay datos para mostrar</p>
            </div>
          </div>
        </div>

        <!-- Servicios con stock bajo -->
        <div class="widget-card">
          <div class="widget-header">
            <h3 class="widget-title">
              <i class="fas fa-exclamation-triangle"></i>
              Alertas de Stock
            </h3>
            <router-link to="/servicios" class="widget-action">
              Ver Todos
            </router-link>
          </div>
          <div class="widget-content">
            <div v-if="productosStockBajo.length > 0" class="alerts-list">
              <div
                v-for="producto in productosStockBajo.slice(0, 5)"
                :key="producto.id"
                class="alert-item"
              >
                <div class="alert-icon">
                  <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-info">
                  <div class="alert-name">{{ producto.name }}</div>
                  <div class="alert-detail">Stock: {{ producto.stock_actual }} / Mín: {{ producto.min_stock }}</div>
                </div>
              </div>
            </div>
            <div v-else class="no-data">
              <i class="fas fa-check-circle"></i>
              <p>Todos los servicios tienen stock adecuado</p>
            </div>
          </div>
        </div>

        <!-- Actividad reciente -->
        <div class="widget-card">
          <div class="widget-header">
            <h3 class="widget-title">
              <i class="fas fa-clock"></i>
              Actividad Reciente
            </h3>
          </div>
          <div class="widget-content">
            <div class="activity-list">
              <div
                v-for="(activity, index) in recentActivity"
                :key="index"
                class="activity-item"
              >
                <div class="activity-icon">
                  <i :class="activity.icon"></i>
                </div>
                <div class="activity-info">
                  <div class="activity-text">{{ activity.text }}</div>
                  <div class="activity-time">{{ activity.time }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal de notificaciones -->
    <div v-if="showNotifications" class="modal-overlay" @click="showNotifications = false">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>Notificaciones</h3>
          <button class="modal-close" @click="showNotifications = false">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <p>No hay notificaciones nuevas</p>
        </div>
      </div>
    </div>

    <!-- Auth notice (top-right) -->
    <transition name="modal-fade">
      <div v-if="authNotice.visible" class="modal-fixed">
        <div class="modal-card" role="status" aria-live="polite">
          <div class="modal-header">
            <i class="fas fa-check-circle" style="color:#3bd16f"></i>
            <span class="modal-title">Operación exitosa</span>
          </div>
          <div class="modal-body">{{ authNotice.message }}</div>
          <div class="modal-actions">
            <button class="btn-futuristic" type="button" @click="authNotice.visible=false">Cerrar</button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onBeforeUnmount, nextTick, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Chart, registerables } from 'chart.js'

Chart.register(...registerables)

// Estado reactivo
const isLoading = ref(false)
const showNotifications = ref(false)
const stats = reactive({
  totalProductos: 0,
  stockBajo: 0,
  totalEmpresas: 0,
  valorInventario: '$0'
})

const productosStockBajo = ref([])

// Aviso tras autenticación
const authNotice = reactive({ visible: false, message: '' })
const categoriaData = ref([])
const categoriaChart = ref(null)
let categoriaChartInstance = null
const recentActivity = ref([
  {
    icon: 'fas fa-plus-circle',
    text: 'Nuevo producto agregado: Laptop Dell Inspiron 15',
    time: 'Hace 15 minutos'
  },
  {
    icon: 'fas fa-exclamation-triangle',
    text: 'Alerta: Stock bajo en Teclado Mecánico RGB',
    time: 'Hace 1 hora'
  },
  {
    icon: 'fas fa-edit',
    text: 'Actualización de precio: Monitor Samsung 27"',
    time: 'Hace 2 horas'
  },
  {
    icon: 'fas fa-box',
    text: 'Pedido recibido: 50 unidades de Mouse Logitech',
    time: 'Hace 3 horas'
  },
  {
    icon: 'fas fa-user-plus',
    text: 'Nuevo usuario registrado: Carlos López',
    time: 'Hace 5 horas'
  },
  {
    icon: 'fas fa-chart-line',
    text: 'Reporte mensual generado exitosamente',
    time: 'Hace 8 horas'
  }
])

const currentUser = ref(null)

// Datos simulados para demostración
const loadDashboardData = () => {
  // Datos simulados para demostración
  stats.totalProductos = 127
  stats.stockBajo = 8
  stats.totalEmpresas = 1
  stats.valorInventario = '$45,780'

  productosStockBajo.value = [
    { id: 1, name: 'Laptop Dell Inspiron 15', stock_actual: 2, min_stock: 5 },
    { id: 2, name: 'Mouse Logitech MX Master', stock_actual: 1, min_stock: 10 },
    { id: 3, name: 'Teclado Mecánico RGB', stock_actual: 0, min_stock: 8 },
    { id: 4, name: 'Monitor Samsung 27"', stock_actual: 3, min_stock: 6 },
    { id: 5, name: 'Webcam HD 1080p', stock_actual: 1, min_stock: 4 },
    { id: 6, name: 'Auriculares Bluetooth', stock_actual: 2, min_stock: 12 },
    { id: 7, name: 'Cable HDMI 2m', stock_actual: 4, min_stock: 15 },
    { id: 8, name: 'Hub USB-C 7 puertos', stock_actual: 0, min_stock: 5 }
  ]

  categoriaData.value = [
    { categoria: 'Electrónica', cantidad: 45 },
    { categoria: 'Accesorios', cantidad: 32 },
    { categoria: 'Periféricos', cantidad: 28 },
    { categoria: 'Audio', cantidad: 15 },
    { categoria: 'Cables', cantidad: 7 }
  ]
  // crear/redibujar gráfico cuando se cargan los datos simulados
  nextTick(() => { createCategoriaChart() })
}

const createCategoriaChart = () => {
  if (categoriaChartInstance) {
    categoriaChartInstance.destroy()
    categoriaChartInstance = null
  }

  if (!categoriaChart.value || !categoriaData.value || !categoriaData.value.length) return

  const ctx = categoriaChart.value.getContext('2d')
  const labels = categoriaData.value.map(c => c.categoria)
  const dataVals = categoriaData.value.map(c => c.cantidad)

  categoriaChartInstance = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [
        {
          data: dataVals,
          backgroundColor: [
            'rgba(138, 43, 226, 0.8)',
            'rgba(189, 147, 255, 0.8)',
            'rgba(0, 200, 255, 0.8)',
            'rgba(0, 230, 150, 0.8)',
            'rgba(255, 193, 7, 0.8)'
          ],
          borderColor: '#1a0033',
          borderWidth: 2
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { color: '#ffffff', font: { size: 12 } }
        }
      }
    }
  })
}

watch(categoriaData, (val) => {
  if (val && val.length) {
    nextTick(() => { createCategoriaChart() })
  }
})

const handleResize = () => {
  if (categoriaChartInstance) {
    nextTick(() => { createCategoriaChart() })
  }
}

// Métodos
const refreshData = () => {
  isLoading.value = true
  setTimeout(() => {
    loadDashboardData()
    isLoading.value = false
  }, 1000)
}

// Lifecycle
onMounted(() => {
  loadDashboardData()
  window.addEventListener('resize', handleResize)
  try {
    const raw = localStorage.getItem('onoxfri_user')
    if (raw) currentUser.value = JSON.parse(raw)
  } catch {}
  try {
    const msg = sessionStorage.getItem('auth_notice')
    if (msg) {
      authNotice.message = msg
      authNotice.visible = true
      sessionStorage.removeItem('auth_notice')
      setTimeout(() => { authNotice.visible = false }, 2500)
    } else {
      // Fallback: si no hay mensaje pero hay token, mostrar confirmación genérica
      const token = localStorage.getItem('onoxfri_token')
      if (token) {
        authNotice.message = 'Inicio de sesión exitoso'
        authNotice.visible = true
        setTimeout(() => { authNotice.visible = false }, 1800)
      }
    }
  } catch {}
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
  if (categoriaChartInstance) categoriaChartInstance.destroy()
})
</script>

<style scoped>
/* =====================================================
   DASHBOARD - ESTILOS CORREGIDOS PARA NUEVO LAYOUT
   ===================================================== */

.dashboard-container {
  width: 100%;
  min-height: 100vh;
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  padding: 1.5rem 0;
  border-bottom: 2px solid rgba(75, 0, 130, 0.1);

  .dashboard-title {
    font-family: 'Orbitron', monospace;
    font-size: 2rem;
    font-weight: 700;
    color: var(--accent-primary);
    display: flex;
    align-items: center;
    margin: 0;

    i {
      margin-right: 1rem;
      font-size: 2.25rem;
    }
  }

  .dashboard-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
  }
}

/* Estadísticas */
.dashboard-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
  margin-bottom: 3rem;
}

.stat-card {
  background: var(--bg-secondary);
  border: 2px solid rgba(75, 0, 130, 0.2);
  border-radius: 16px;
  padding: 2rem 1.5rem;
  text-align: center;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;

  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #4B0082, #6B1FA8, #8A2BE2);
  }

  &:hover {
    transform: translateY(-5px);
    border-color: var(--accent-primary);
    box-shadow: 0 15px 35px rgba(75, 0, 130, 0.15);
  }

  .stat-value {
    font-family: 'Orbitron', monospace;
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--accent-primary);
    margin-bottom: 0.5rem;
    line-height: 1;
  }

  .stat-label {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 0.875rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
  }
}

/* Widgets del dashboard */
.dashboard-widgets {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 2rem;
}

.widget-card {
  background: var(--bg-secondary);
  border: 2px solid rgba(75, 0, 130, 0.2);
  border-radius: 20px;
  overflow: hidden;
  transition: all 0.3s ease;
  position: relative;

  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #4B0082, #6B1FA8);
  }

  &:hover {
    border-color: var(--accent-primary);
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(75, 0, 130, 0.1);
  }
}

.widget-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  background: linear-gradient(135deg, rgba(75, 0, 130, 0.05), rgba(107, 31, 168, 0.05));

  .widget-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--accent-primary);
    margin: 0;
    display: flex;
    align-items: center;

    i {
      margin-right: 0.75rem;
      font-size: 1.25rem;
    }
  }

  .widget-action {
    color: var(--accent-primary);
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    border: 1px solid transparent;

    &:hover {
      background: rgba(75, 0, 130, 0.1);
      border-color: rgba(75, 0, 130, 0.2);
      color: var(--accent-secondary);
    }
  }
}

.widget-content {
  padding: 1.5rem;

  .chart-container {
    height: 300px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .no-data {
    text-align: center;
    padding: 3rem 1rem;
    color: var(--text-secondary);

    i {
      font-size: 3rem;
      margin-bottom: 1rem;
      color: var(--accent-primary);
    }

    p {
      margin: 0;
      font-size: 0.875rem;
    }
  }

  /* User info grid */
  .user-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
  }
  .user-field {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    border-radius: 12px;
    border: 1px solid rgba(75, 0, 130, 0.2);
    background: rgba(75, 0, 130, 0.06);
  }

  .alerts-list {
    max-height: 300px;
    overflow-y: auto;
  }

  .alert-item {
    display: flex;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid rgba(75, 0, 130, 0.1);
    transition: background-color 0.3s ease;

    &:hover {
      background: rgba(75, 0, 130, 0.05);
    }

    &:last-child {
      border-bottom: none;
    }
  }

  .alert-icon {
    width: 40px;
    height: 40px;
    background: #ffc107;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
    flex-shrink: 0;
  }

  .alert-info {
    flex: 1;

    .alert-name {
      font-weight: 600;
      color: var(--text-primary);
      margin-bottom: 0.25rem;
    }

    .alert-detail {
      font-size: 0.875rem;
      color: var(--text-secondary);
    }
  }

  .activity-list {
    .activity-item {
      display: flex;
      align-items: center;
      padding: 1rem;
      border-bottom: 1px solid rgba(75, 0, 130, 0.1);

      &:last-child {
        border-bottom: none;
      }
    }

    .activity-icon {
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, #4B0082, #6B1FA8);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      margin-right: 1rem;
      flex-shrink: 0;
    }

    .activity-info {
      flex: 1;

      .activity-text {
        font-weight: 500;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
      }

      .activity-time {
        font-size: 0.875rem;
        color: var(--text-secondary);
      }
    }
  }
}

/* Modal de notificaciones */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
}

.modal-content {
  background: var(--bg-primary);
  border: 2px solid rgba(75, 0, 130, 0.2);
  border-radius: 20px;
  width: 90%;
  max-width: 500px;
  max-height: 80vh;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid rgba(75, 0, 130, 0.2);

  h3 {
    margin: 0;
    color: var(--accent-primary);
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.25rem;
  }
}

.modal-close {
  background: none;
  border: none;
  font-size: 1.5rem;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 50%;
  transition: all 0.3s ease;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;

  &:hover {
    background: rgba(75, 0, 130, 0.1);
    color: var(--accent-primary);
  }
}

.modal-body {
  padding: 1.5rem;
  text-align: center;
  color: var(--text-secondary);
}

/* Top-right auth notice modal */
.modal-fixed {
  position: fixed;
  top: 16px;
  right: 16px;
  z-index: 3000;
}
.modal-card {
  width: min(92vw, 380px);
  background: var(--bg-primary, #12011f);
  border: 1px solid rgba(138, 43, 226, 0.35);
  border-radius: 12px;
  box-shadow: 0 20px 50px rgba(0,0,0,0.35);
  padding: 0.9rem 1rem;
}
.modal-header { display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem; }
.modal-title { color: #fff; font-weight: 700; font-family: 'Space Grotesk', sans-serif; }
.modal-body { color:#eae3f7; margin:0.25rem 0 0.6rem; line-height:1.35; text-align:left; }
.modal-actions { display:flex; justify-content:flex-end; }

/* Modal transition */
.modal-fade-enter-active,
.modal-fade-leave-active { transition: opacity 0.18s ease; }
.modal-fade-enter-from,
.modal-fade-leave-to { opacity: 0; }

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 1200px) {
  .dashboard-widgets {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 992px) {
  .dashboard-header {
    flex-direction: column;
    align-items: stretch;
    gap: 1.5rem;
    text-align: center;
  }

  .dashboard-title {
    justify-content: center;
  }

  .dashboard-actions {
    justify-content: center;
  }
}

@media (max-width: 768px) {
  .dashboard-container {
    padding: 1rem;
  }

  .dashboard-header {
    margin-bottom: 1.5rem;
    padding: 1rem 0;
  }

  .dashboard-title {
    font-size: 1.75rem;

    i {
      font-size: 2rem;
    }
  }

  .dashboard-stats {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
  }

  .stat-card {
    padding: 1.5rem 1rem;

    .stat-value {
      font-size: 2rem;
    }
  }

  .dashboard-widgets {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }
}

@media (max-width: 480px) {
  .dashboard-header {
    text-align: center;
  }

  .dashboard-title {
    font-size: 1.5rem;
    flex-direction: column;
    gap: 0.5rem;

    i {
      font-size: 1.75rem;
      margin-right: 0;
    }
  }

  .dashboard-actions {
    flex-direction: column;
    gap: 0.75rem;
  }

  .dashboard-stats {
    grid-template-columns: 1fr;
  }
}
</style>