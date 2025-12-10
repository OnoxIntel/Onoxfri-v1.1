<template>
  <div class="mobile-layout">
    <main class="mobile-page">
    <header class="mobile-header">
      <button class="back-btn" @click="$router.push('/dashboard')">
        <i class="bi bi-arrow-left"></i>
      </button>
      <h1><i class="bi bi-file-earmark-bar-graph"></i> Reportes</h1>
      <button class="export-btn" @click="printReport">
        <i class="bi bi-filetype-pdf"></i>
      </button>
    </header>

    <!-- Filtros -->
    <section class="filters-section" v-if="!noData">
      <div class="filter-row">
        <select v-model="selectedReport" class="filter-select">
          <option value="general">General</option>
          <option value="inventario">Inventario</option>
          <option value="servicios">Servicios</option>
          <option value="pagos">Pagos / Caja</option>
          <option value="suscripciones">Suscripciones</option>
          <option value="pedidos">Pedidos</option>
          <option value="clientes">Clientes</option>
          <option value="categorias">Categorías</option>
        </select>
      </div>
      <div class="filter-row">
        <input type="date" v-model="fechaInicio" :max="maxDate" class="filter-input" />
        <input type="date" v-model="fechaFin" :max="maxDate" class="filter-input" />
      </div>
      <button class="btn-generate" @click="generateReport">
        <i class="bi bi-funnel"></i> Generar Reporte
      </button>
    </section>

    <!-- Tabla resumen sólo para PDF (mobile) -->
    <section class="print-summary" v-if="!noData">
      <h2 class="print-summary-title">Resumen del reporte</h2>
      <table class="print-summary-table">
        <tbody>
          <tr>
            <th>Tipo de reporte</th>
            <td>{{ moduleChartTitle }}</td>
          </tr>
          <tr>
            <th>Rango de fechas</th>
            <td>
              <span v-if="fechaInicio && fechaFin">{{ fechaInicio }} · {{ fechaFin }}</span>
              <span v-else>Sin rango definido</span>
            </td>
          </tr>
          <tr>
            <th>Ventas / Valor inventario</th>
            <td>${{ stats.ventasTotales }}</td>
          </tr>
          <tr>
            <th>Servicios registrados</th>
            <td>{{ stats.totalProductos }}</td>
          </tr>
          <tr>
            <th>Pagos (cantidad / total)</th>
            <td>{{ stats.pagosCantidad }} pagos · ${{ stats.pagosTotal }}</td>
          </tr>
          <tr>
            <th>Suscripciones (totales)</th>
            <td>
              Total: {{ stats.suscripcionesTotal }}
              (Vigentes: {{ stats.suscripcionesVigentes }}, Vencidas: {{ stats.suscripcionesVencidas }}, Programadas: {{ stats.suscripcionesProgramadas }})
            </td>
          </tr>
          <tr>
            <th>Pedidos (cantidad / importe)</th>
            <td>{{ stats.pedidosTotal }} pedidos · ${{ stats.pedidosImporteTotal }}</td>
          </tr>
          <tr>
            <th>Clientes / Categorías</th>
            <td>{{ stats.clientesTotal }} clientes · {{ stats.categoriasTotal }} categorías</td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- KPIs -->
    <section class="kpis-section" v-if="!noData && (Number(stats.ventasTotales) > 0 || stats.totalProductos > 0)">
      <div class="kpi-card">
        <div class="kpi-icon"><i class="bi bi-currency-dollar"></i></div>
        <div class="kpi-info">
          <div class="kpi-label">Ventas Totales</div>
          <div class="kpi-value">${{ stats.ventasTotales }}</div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon"><i class="bi bi-broadcast"></i></div>
        <div class="kpi-info">
          <div class="kpi-label">Servicios</div>
          <div class="kpi-value">{{ stats.totalProductos }}</div>
        </div>
      </div>
      <div class="kpi-card" v-if="selectedReport === 'general' || selectedReport === 'pagos'">
        <div class="kpi-icon"><i class="bi bi-wallet2"></i></div>
        <div class="kpi-info">
          <div class="kpi-label">Pagos (total)</div>
          <div class="kpi-value">${{ stats.pagosTotal }}</div>
        </div>
      </div>
      <div class="kpi-card" v-if="selectedReport === 'general' || selectedReport === 'pedidos'">
        <div class="kpi-icon"><i class="bi bi-card-checklist"></i></div>
        <div class="kpi-info">
          <div class="kpi-label">Pedidos</div>
          <div class="kpi-value">{{ stats.pedidosTotal }}</div>
        </div>
      </div>
    </section>

    <!-- Tabla detallada de Inventario / Servicios (versión móvil) -->
    <section
      v-if="!noData && (selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios') && topProductos.length > 0"
      class="mobile-table-section"
    >
      <div class="mobile-table-card">
        <div class="card-header">
          <h3><i class="bi bi-box-seam"></i> Detalle de Inventario / Servicios</h3>
        </div>
        <div class="card-body">
          <div class="mobile-table-container">
            <table class="mobile-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Servicio</th>
                  <th>Stock</th>
                  <th>Precio</th>
                  <th>Valor estimado</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(p, index) in topProductos" :key="p.id || index">
                  <td>{{ index + 1 }}</td>
                  <td>{{ p.nombre }}</td>
                  <td>{{ p.stock ?? '—' }}</td>
                  <td>${{ Number(p.precio || 0).toFixed(2) }}</td>
                  <td>${{ Number(p.ventas || 0).toFixed(2) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <!-- Gráficos -->
    <section class="charts-section" v-if="!noData">
      <div class="chart-card" v-if="selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios'">
        <div class="chart-header">
          <h3><i class="bi bi-bar-chart"></i> Inventario por Servicio</h3>
        </div>
        <div class="chart-body">
          <canvas ref="ventasChart"></canvas>
        </div>
      </div>

      <div class="chart-card" v-if="selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios' || selectedReport === 'pagos' || selectedReport === 'suscripciones' || selectedReport === 'pedidos' || selectedReport === 'clientes' || selectedReport === 'categorias'">
        <div class="chart-header">
          <h3><i class="bi bi-graph-up"></i> {{ moduleChartTitle }}</h3>
        </div>
        <div class="chart-body">
          <canvas ref="categoriasChart"></canvas>
        </div>
      </div>
    </section>

    <!-- Resumen transaccional -->
    <section class="reports-section" v-if="!noData">
      <div class="report-card" v-if="selectedReport === 'general' || selectedReport === 'pagos'">
        <div class="card-header">
          <h3><i class="bi bi-wallet2"></i> Pagos / Caja</h3>
        </div>
        <div class="card-body">
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Cantidad de pagos</div>
              <div class="item-detail">{{ stats.pagosCantidad }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Monto total cobrado</div>
              <div class="item-detail">${{ stats.pagosTotal }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="report-card" v-if="selectedReport === 'general' || selectedReport === 'suscripciones'">
        <div class="card-header">
          <h3><i class="bi bi-repeat"></i> Suscripciones</h3>
        </div>
        <div class="card-body">
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Total suscripciones</div>
              <div class="item-detail">{{ stats.suscripcionesTotal }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Vigentes</div>
              <div class="item-detail">{{ stats.suscripcionesVigentes }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Vencidas</div>
              <div class="item-detail">{{ stats.suscripcionesVencidas }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Programadas</div>
              <div class="item-detail">{{ stats.suscripcionesProgramadas }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="report-card" v-if="selectedReport === 'general' || selectedReport === 'pedidos'">
        <div class="card-header">
          <h3><i class="bi bi-card-checklist"></i> Pedidos</h3>
        </div>
        <div class="card-body">
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Total pedidos</div>
              <div class="item-detail">{{ stats.pedidosTotal }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Importe total (aprox.)</div>
              <div class="item-detail">${{ stats.pedidosImporteTotal }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="report-card" v-if="selectedReport === 'general' || selectedReport === 'clientes' || selectedReport === 'categorias'">
        <div class="card-header">
          <h3><i class="bi bi-people"></i> Clientes y Categorías</h3>
        </div>
        <div class="card-body">
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Total clientes</div>
              <div class="item-detail">{{ stats.clientesTotal }}</div>
            </div>
          </div>
          <div class="list-item">
            <div class="item-info">
              <div class="item-name">Total categorías</div>
              <div class="item-detail">{{ stats.categoriasTotal }}</div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <div v-if="noData" class="empty-body" style="margin: 16px">
      <i class="bi bi-file-earmark-bar-graph"></i>
      <div class="empty-title">Sé el primero en empezar</div>
      <div class="empty-sub">Aún no hay reportes</div>
    </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, onBeforeUnmount, nextTick, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Chart, registerables } from 'chart.js'
import apiClient from '@/apiClient'

Chart.register(...registerables)

const router = useRouter()

// Estado global similar a escritorio
const selectedReport = ref('general')
const fechaInicio = ref('')
const fechaFin = ref('')

const maxDate = computed(() => {
  const today = new Date()
  return today.toISOString().split('T')[0]
})

const stats = reactive({ 
  ventasTotales: '0',
  totalProductos: 0,
  pagosCantidad: 0,
  pagosTotal: '0.00',
  suscripcionesTotal: 0,
  suscripcionesVigentes: 0,
  suscripcionesVencidas: 0,
  suscripcionesProgramadas: 0,
  pedidosTotal: 0,
  pedidosImporteTotal: '0.00',
  clientesTotal: 0,
  categoriasTotal: 0,
})

// Inventario / servicios
const topProductos = ref([])
const topCategorias = ref([])
const ventasDiarias = ref([])
const alertasStock = ref([])
const report = reactive({ low: [], out: [], top: [] })

// Datos detallados de otros módulos
const pagosRows = ref([])
const susRows = ref([])
const pedidosRows = ref([])
const clientesRows = ref([])
const categoriasRows = ref([])

const ventasChart = ref(null)
const categoriasChart = ref(null)
let ventasChartInstance = null
let categoriasChartInstance = null

const noData = computed(() =>
  topProductos.value.length === 0 &&
  topCategorias.value.length === 0 &&
  ventasDiarias.value.length === 0 &&
  alertasStock.value.length === 0
)

const printReport = () => {
  window.print()
}

const calcularEstadoSuscripcionPorFechas = (item) => {
  const hoy = new Date()
  const inicio = item.fecha_inicio ? new Date(item.fecha_inicio) : null
  const fin = item.fecha_fin ? new Date(item.fecha_fin) : null

  if (inicio && hoy < inicio) {
    return 'programada'
  }

  if (fin && hoy > fin) {
    return 'vencida'
  }

  if (inicio && (!fin || (hoy >= inicio && hoy <= fin))) {
    return 'vigente'
  }

  return item.estado || 'sin_definir'
}

const moduleChartTitle = computed(() => {
  switch (selectedReport.value) {
    case 'pagos': return 'Pagos por Método de Pago'
    case 'suscripciones': return 'Suscripciones por Estado'
    case 'pedidos': return 'Pedidos por Proveedor'
    case 'clientes': return 'Clientes Activos vs Inactivos'
    case 'categorias': return 'Categorías Activas vs Inactivas'
    case 'servicios': return 'Servicios por Valor Estimado'
    case 'inventario': return 'Resumen de Inventario'
    default: return 'Resumen por Módulo'
  }
})

const load = () => {
  const hoy = new Date()
  const hace30dias = new Date()
  hace30dias.setDate(hoy.getDate() - 30)

  fechaFin.value = hoy.toISOString().split('T')[0]
  fechaInicio.value = hace30dias.toISOString().split('T')[0]

  generateReport()
}

const generateReport = async () => {
  // 1) Inventario / servicios
  try {
    const { data } = await apiClient.get('/reportes', { params: { limit: 50 } })
    if (data && data.success) {
      const payload = data.data || {}

      report.low = payload.low_stock || []
      report.out = payload.out_of_stock || []
      report.top = payload.top_value || []

      stats.totalProductos = (report.top || []).length
      const totalValor = (report.top || []).reduce((acc, r) => acc + Number(r.valor ?? (r.stock * r.precio) ?? 0), 0)
      stats.ventasTotales = totalValor.toFixed(2)

      alertasStock.value = [...report.low, ...report.out].map(r => ({
        producto: r.nombre || r.name,
        stock: r.stock,
        id: r.id,
      }))

      topProductos.value = report.top.map(r => ({
        id: r.id,
        nombre: r.nombre || r.name,
        ventas: Math.round((r.valor ?? (r.stock * r.precio)) || 0),
        stock: r.stock,
        precio: r.precio,
      }))
    } else {
      report.low = []; report.out = []; report.top = []
      alertasStock.value = []
      topProductos.value = []
    }
  } catch {
    report.low = []; report.out = []; report.top = []
    alertasStock.value = []
    topProductos.value = []
  }

  // 2) Otros módulos
  try {
    const [pagosRes, susRes, pedRes, cliRes, catRes] = await Promise.allSettled([
      apiClient.get('/pagos'),
      apiClient.get('/suscripciones'),
      apiClient.get('/pedidos'),
      apiClient.get('/clientes'),
      apiClient.get('/categories'),
    ])

    // Pagos
    if (pagosRes.status === 'fulfilled' && pagosRes.value?.data?.success) {
      const rows = pagosRes.value.data.data || []
      pagosRows.value = rows
      stats.pagosCantidad = rows.length
      const totalPagos = rows.reduce((acc, p) => acc + Number(p.monto || 0), 0)
      stats.pagosTotal = totalPagos.toFixed(2)
    } else {
      pagosRows.value = []
      stats.pagosCantidad = 0
      stats.pagosTotal = '0.00'
    }

    // Suscripciones
    if (susRes.status === 'fulfilled' && susRes.value?.data?.success) {
      const rows = susRes.value.data.data || []
      susRows.value = rows
      stats.suscripcionesTotal = rows.length

      let vigentes = 0
      let vencidas = 0
      let programadas = 0
      rows.forEach(s => {
        const estadoCalc = calcularEstadoSuscripcionPorFechas(s)
        if (estadoCalc === 'vigente') vigentes++
        else if (estadoCalc === 'vencida') vencidas++
        else if (estadoCalc === 'programada') programadas++
      })
      stats.suscripcionesVigentes = vigentes
      stats.suscripcionesVencidas = vencidas
      stats.suscripcionesProgramadas = programadas
    } else {
      susRows.value = []
      stats.suscripcionesTotal = 0
      stats.suscripcionesVigentes = 0
      stats.suscripcionesVencidas = 0
      stats.suscripcionesProgramadas = 0
    }

    // Pedidos
    if (pedRes.status === 'fulfilled' && pedRes.value?.data?.success) {
      const rows = pedRes.value.data.data || []
      pedidosRows.value = rows
      stats.pedidosTotal = rows.length
      const totalImporte = rows.reduce((acc, p) => acc + (Number(p.precio_unitario || 0) * Number(p.cantidad || 0)), 0)
      stats.pedidosImporteTotal = totalImporte.toFixed(2)
    } else {
      pedidosRows.value = []
      stats.pedidosTotal = 0
      stats.pedidosImporteTotal = '0.00'
    }

    // Clientes
    if (cliRes.status === 'fulfilled' && cliRes.value?.data?.success) {
      const rows = cliRes.value.data.data || []
      clientesRows.value = rows
      stats.clientesTotal = rows.length
    } else {
      clientesRows.value = []
      stats.clientesTotal = 0
    }

    // Categorías
    if (catRes.status === 'fulfilled' && catRes.value?.data?.success) {
      const rows = catRes.value.data.data || []
      categoriasRows.value = rows
      stats.categoriasTotal = rows.length
    } else {
      categoriasRows.value = []
      stats.categoriasTotal = 0
    }
  } catch {
    pagosRows.value = []
    susRows.value = []
    pedidosRows.value = []
    clientesRows.value = []
    categoriasRows.value = []
  }

  nextTick(() => { createCharts() })
}

// Redibujar cuando cambian los datos o el tipo
watch([topProductos, alertasStock], () => {
  nextTick(() => { createCharts() })
})

watch(selectedReport, () => {
  nextTick(() => { createCharts() })
})

const createCharts = () => {
  if (ventasChartInstance) ventasChartInstance.destroy()
  if (categoriasChartInstance) categoriasChartInstance.destroy()

  // Barra: inventario por servicio
  if (ventasChart.value && (selectedReport.value === 'general' || selectedReport.value === 'inventario' || selectedReport.value === 'servicios')) {
    const labels = report.top.map(t => t.nombre || t.name)
    const dataVals = report.top.map(t => Number(t.valor ?? (t.stock * t.precio) ?? 0))
    const ctx = ventasChart.value.getContext('2d')
    ventasChartInstance = new Chart(ctx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Valor ($)',
          data: dataVals,
          backgroundColor: 'rgba(138, 43, 226, 0.6)',
          borderColor: 'rgba(189, 147, 255, 1)',
          borderWidth: 2,
          borderRadius: 6,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#ffffff', font: { size: 10 } } } },
        scales: {
          y: { beginAtZero: true, ticks: { color: '#a89bb9', font: { size: 9 } }, grid: { color: 'rgba(189,147,255,0.1)' } },
          x: { ticks: { color: '#a89bb9', font: { size: 9 } }, grid: { color: 'rgba(189,147,255,0.1)' } },
        },
      }
    })
  }

  // Doughnut: depende del tipo seleccionado
  if (categoriasChart.value) {
    const ctx = categoriasChart.value.getContext('2d')
    let labels = []
    let dataVals = []

    switch (selectedReport.value) {
      case 'servicios': {
        labels = topProductos.value.map(p => p.nombre)
        dataVals = topProductos.value.map(p => Number(p.ventas || 0))
        break
      }
      case 'pagos': {
        const counts = {}
        pagosRows.value.forEach(p => {
          const metodo = p.metodo_pago || 'Sin método'
          counts[metodo] = (counts[metodo] || 0) + 1
        })
        labels = Object.keys(counts)
        dataVals = Object.values(counts)
        break
      }
      case 'suscripciones': {
        let vig = 0; let ven = 0; let prog = 0
        susRows.value.forEach(s => {
          const estado = calcularEstadoSuscripcionPorFechas(s)
          if (estado === 'vigente') vig++
          else if (estado === 'vencida') ven++
          else if (estado === 'programada') prog++
        })
        labels = ['Vigentes', 'Vencidas', 'Programadas']
        dataVals = [vig, ven, prog]
        break
      }
      case 'pedidos': {
        const counts = {}
        pedidosRows.value.forEach(p => {
          const proveedor = p.proveedor_nombre || 'Sin proveedor'
          counts[proveedor] = (counts[proveedor] || 0) + 1
        })
        labels = Object.keys(counts)
        dataVals = Object.values(counts)
        break
      }
      case 'clientes': {
        let activos = 0; let inactivos = 0
        clientesRows.value.forEach(c => {
          const activo = (c.is_active === 0 || c.is_active === false) ? 0 : 1
          if (activo) activos++
          else inactivos++
        })
        labels = ['Activos', 'Inactivos']
        dataVals = [activos, inactivos]
        break
      }
      case 'categorias': {
        let activas = 0; let inactivas = 0
        categoriasRows.value.forEach(cat => {
          const activa = (cat.is_active === 0 || cat.is_active === false) ? 0 : 1
          if (activa) activas++
          else inactivas++
        })
        labels = ['Activas', 'Inactivas']
        dataVals = [activas, inactivas]
        break
      }
      case 'inventario':
      case 'general':
      default: {
        labels = ['Pagos', 'Suscripciones', 'Pedidos', 'Clientes', 'Categorías']
        dataVals = [
          Number(stats.pagosCantidad || 0),
          Number(stats.suscripcionesTotal || 0),
          Number(stats.pedidosTotal || 0),
          Number(stats.clientesTotal || 0),
          Number(stats.categoriasTotal || 0),
        ]
        break
      }
    }

    categoriasChartInstance = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data: dataVals,
          label: 'Registros',
          backgroundColor: [
            'rgba(0, 255, 163, 0.75)',
            'rgba(138, 43, 226, 0.75)',
            'rgba(255, 193, 7, 0.85)',
            'rgba(255, 99, 132, 0.85)',
            'rgba(54, 162, 235, 0.85)',
          ],
          borderColor: '#1a0033',
          borderWidth: 2,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { color: '#ffffff', font: { size: 10 }, padding: 10 } } },
      },
    })
  }
}

onMounted(() => load())

onBeforeUnmount(() => {
  if (ventasChartInstance) ventasChartInstance.destroy()
  if (categoriasChartInstance) categoriasChartInstance.destroy()
})
</script>

<style scoped>
.mobile-layout {
  display: flex;
  flex-direction: column;
  height: 100vh;
  width: 100%;
  max-width: 100vw;
  overflow: hidden;
}

.mobile-page {
  position: relative;
  padding-bottom: 100px; /* espacio para la downbar */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
}

.mobile-header { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #1a0033 0%, #0a001a 100%); padding: 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid rgba(138,43,226,0.3); box-shadow: 0 4px 20px rgba(138,43,226,0.2); }
.mobile-header h1 { margin: 0; font-size: 1.3rem; color: #ffffff; font-family: 'Orbitron', monospace; display: flex; align-items: center; gap: 8px; }
.back-btn, .export-btn { background: rgba(138,43,226,0.2); border: 1px solid rgba(189,147,255,0.3); color: #ffffff; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; cursor: pointer; }
.back-btn:active, .export-btn:active { background: rgba(138,43,226,0.4); }

.filters-section { padding: 16px; background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; margin: 16px; }
.filter-row { display: flex; gap: 10px; margin-bottom: 10px; }
.filter-select, .filter-input { flex: 1; padding: 12px; background: rgba(18,0,40,0.95); border: 1px solid rgba(189,147,255,0.5); border-radius: 10px; color: #d0c1ff; font-size: 0.95rem; }
.filter-select:focus, .filter-input:focus { outline: none; border-color: rgba(189,147,255,0.9); background: rgba(40,0,80,0.95); }
.btn-generate { width: 100%; padding: 12px; background: linear-gradient(135deg, #6B1FA8, #8B5CF6); color: #fff; border: none; border-radius: 10px; font-weight: 600; font-size: 1rem; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; }
.btn-generate:active { transform: scale(0.98); }

.kpis-section { display: grid; grid-template-columns: 1fr; gap: 12px; padding: 0 16px; margin-bottom: 16px; }
.kpi-card { background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%); border: 2px solid rgba(138,43,226,0.35); border-radius: 14px; padding: 14px; display: flex; align-items: center; gap: 12px; box-shadow: 0 8px 20px rgba(138,43,226,0.12); }
.kpi-icon { width: 45px; height: 45px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: #bd93ff; }
.kpi-info { flex: 1; }
.kpi-label { color: #f0e1ff; font-size: 0.75rem; font-weight: 600; margin-bottom: 4px; }
.kpi-value { font-family: 'Orbitron', monospace; font-size: 1.4rem; color: #ffffff; text-shadow: 0 0 6px rgba(255,255,255,.3); }

.charts-section { padding: 0 16px; display: flex; flex-direction: column; gap: 16px; margin-bottom: 16px; }
.chart-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(138,43,226,0.15); }
.chart-header { padding: 12px 14px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.chart-header h3 { margin: 0; font-size: 1rem; color: #ffffff; font-weight: 700; display: flex; align-items: center; gap: 8px; }
.chart-body { padding: 16px; height: 250px; }

.reports-section { padding: 0 16px; display: flex; flex-direction: column; gap: 16px; }
.report-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(138,43,226,0.15); }
.card-header { padding: 12px 14px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.card-header h3 { margin: 0; font-size: 1rem; color: #ffffff; font-weight: 700; display: flex; align-items: center; gap: 8px; }
.card-body { padding: 12px; }

.list-item { display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 10px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.02); margin-bottom: 8px; }
.list-item:last-child { margin-bottom: 0; }
.list-item i { color: #ffffff; font-size: 1.1rem; }
.item-info { flex: 1; display: flex; flex-direction: column; gap: 4px; }
.item-name { color: #ffffff; font-weight: 600; font-size: 0.95rem; }
.item-detail { color: #a89bb9; font-size: 0.85rem; }
.item-detail.warn { color: #ff8074; font-weight: 700; }
.empty { color: #a89bb9; text-align: center; padding: 20px; font-size: 0.9rem; }

/* Empty state (large) */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 48px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

.rank { width: 32px; height: 32px; background: linear-gradient(135deg, #4B0082, #6B1FA8); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #ffffff; font-size: 0.9rem; flex-shrink: 0; }

.mobile-table-section { padding: 0 16px 16px; }
.mobile-table-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(138,43,226,0.15); }
.mobile-table-container { width: 100%; overflow-x: auto; }
.mobile-table { width: 100%; min-width: 620px; border-collapse: collapse; }
.mobile-table thead { background: rgba(138,43,226,0.25); }
.mobile-table th,
.mobile-table td { padding: 8px 10px; font-size: 0.78rem; text-align: left; border-bottom: 1px solid rgba(189,147,255,0.25); color: #f5f0ff; white-space: nowrap; }
.mobile-table th { font-weight: 700; color: #ffffff; }
.mobile-table tbody tr:nth-child(even) { background: rgba(255,255,255,0.02); }

/* Tabla resumen sólo para PDF (mobile) */
.print-summary {
  display: none;
}

.print-summary-table {
  width: 100%;
  border-collapse: collapse;
  margin: 12px 0;
}

.print-summary-title {
  margin: 0 0 6px;
  font-size: 1.1rem;
}

.print-summary-table th,
.print-summary-table td {
  border: 1px solid #dddddd;
  padding: 4px 6px;
  font-size: 0.85rem;
  text-align: left;
}

.print-summary-table th {
  background: #f5f5f5;
  font-weight: 600;
}

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .mobile-layout {
    height: auto;
    max-width: 100%;
    overflow: visible;
  }

  /* Ocultar controles de navegación y filtros en el PDF */
  .mobile-header,
  .filters-section,
  .charts-section,
  .btn-generate {
    display: none !important;
  }

  .mobile-page {
    padding: 0;
    background: #ffffff !important;
    color: #000000 !important;
    overflow: visible;
  }

  .report-card,
  .card-header,
  .card-body,
  .mobile-table-card,
  .mobile-table-section,
  .mobile-table {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  /* Texto en negro */
  .mobile-page *,
  .card-header h3,
  .kpi-value,
  .kpi-label,
  .item-name,
  .item-detail,
  .empty-body,
  .empty-body * {
    color: #000000 !important;
    text-shadow: none !important;
  }

  .mobile-table thead {
    background: #f0f0f0 !important;
  }

  .mobile-table th,
  .mobile-table td {
    color: #000000 !important;
    border-color: #000000 !important;
  }

  /* Mostrar tabla resumen sólo en PDF */
  .print-summary {
    display: block !important;
    margin: 12px 0 18px;
  }
}
</style>