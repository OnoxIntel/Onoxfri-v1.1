<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1><i class="bi bi-file-earmark-bar-graph"></i> Reportes y Análisis</h1>
        <div class="header-actions">
          <button class="btn-export" @click="printReport">
            <i class="bi bi-filetype-pdf"></i> Exportar PDF
          </button>
        </div>
      </div>

      <!-- Filtros -->
      <section class="filters-section" v-if="!noData">
        <div class="filters-card">
          <div class="filter-group">
            <label>Tipo de Reporte</label>
            <select v-model="selectedReport">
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
          <div class="filter-group">
            <label>Fecha Inicio</label>
            <input type="date" v-model="fechaInicio" :max="maxDate" />
          </div>
          <div class="filter-group">
            <label>Fecha Fin</label>
            <input type="date" v-model="fechaFin" :max="maxDate" />
          </div>
          <button class="btn-filter" @click="generateReport">
            <i class="bi bi-funnel"></i> Generar
          </button>
        </div>
      </section>

      <!-- Tabla resumen sólo para PDF/impresión -->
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

      <section class="kpis" v-if="!noData && (Number(stats.ventasTotales) > 0 || stats.totalProductos > 0)">
        <div class="kpi">
          <div class="kpi-icon"><i class="bi bi-currency-dollar"></i></div>
          <div class="kpi-info">
            <div class="kpi-label">Ventas Totales</div>
            <div class="kpi-value" style="font-size: 1.4rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">${{ stats.ventasTotales }}</div>
          </div>
        </div>
        <div class="kpi">
          <div class="kpi-icon"><i class="bi bi-box-seam"></i></div>
          <div class="kpi-info">
            <div class="kpi-label">Servicios</div>
            <div class="kpi-value" style="text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">{{ stats.totalProductos }}</div>
          </div>
        </div>
        <div class="kpi" v-if="selectedReport === 'general' || selectedReport === 'pagos'">
          <div class="kpi-icon"><i class="bi bi-wallet2"></i></div>
          <div class="kpi-info">
            <div class="kpi-label">Pagos (total)</div>
            <div class="kpi-value" style="font-size: 1.4rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">${{ stats.pagosTotal }}</div>
          </div>
        </div>
        <div class="kpi" v-if="selectedReport === 'general' || selectedReport === 'pedidos'">
          <div class="kpi-icon"><i class="bi bi-card-checklist"></i></div>
          <div class="kpi-info">
            <div class="kpi-label">Pedidos</div>
            <div class="kpi-value" style="text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">{{ stats.pedidosTotal }}</div>
          </div>
        </div>
      </section>

      <!-- Gráficos (antes de Pagos/Caja) -->
      <section class="charts-section" v-if="!noData">
        <div class="card chart-card" v-if="selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios'">
          <div class="card-header">
            <h3><i class="bi bi-bar-chart"></i> Inventario por Servicio</h3>
          </div>
          <div class="card-body">
            <canvas ref="ventasChart"></canvas>
          </div>
        </div>

        <div class="card chart-card" v-if="selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios' || selectedReport === 'pagos' || selectedReport === 'suscripciones' || selectedReport === 'pedidos' || selectedReport === 'clientes' || selectedReport === 'categorias'">
          <div class="card-header">
            <h3><i class="bi bi-graph-up"></i> {{ moduleChartTitle }}</h3>
          </div>
          <div class="card-body">
            <canvas ref="categoriasChart"></canvas>
          </div>
        </div>
      </section>

      <!-- Resumen de módulos transaccionales -->
      <section class="grid" v-if="!noData">
        <div class="card" v-if="selectedReport === 'general' || selectedReport === 'pagos'">
          <div class="card-header">
            <h3><i class="bi bi-wallet2"></i> Pagos / Caja</h3>
          </div>
          <div class="card-body list">
            <div class="list-item">
              <span class="name">Cantidad de pagos</span>
              <span class="qty">{{ stats.pagosCantidad }}</span>
            </div>
            <div class="list-item">
              <span class="name">Monto total cobrado</span>
              <span class="qty">${{ stats.pagosTotal }}</span>
            </div>
          </div>
        </div>

        <div class="card" v-if="selectedReport === 'general' || selectedReport === 'suscripciones'">
          <div class="card-header">
            <h3><i class="bi bi-repeat"></i> Suscripciones</h3>
          </div>
          <div class="card-body list">
            <div class="list-item">
              <span class="name">Total suscripciones</span>
              <span class="qty">{{ stats.suscripcionesTotal }}</span>
            </div>
            <div class="list-item">
              <span class="name">Vigentes</span>
              <span class="qty">{{ stats.suscripcionesVigentes }}</span>
            </div>
            <div class="list-item">
              <span class="name">Vencidas</span>
              <span class="qty">{{ stats.suscripcionesVencidas }}</span>
            </div>
            <div class="list-item">
              <span class="name">Programadas</span>
              <span class="qty">{{ stats.suscripcionesProgramadas }}</span>
            </div>
          </div>
        </div>

        <div class="card" v-if="selectedReport === 'general' || selectedReport === 'pedidos'">
          <div class="card-header">
            <h3><i class="bi bi-card-checklist"></i> Pedidos</h3>
          </div>
          <div class="card-body list">
            <div class="list-item">
              <span class="name">Total pedidos</span>
              <span class="qty">{{ stats.pedidosTotal }}</span>
            </div>
            <div class="list-item">
              <span class="name">Importe total (aprox.)</span>
              <span class="qty">${{ stats.pedidosImporteTotal }}</span>
            </div>
          </div>
        </div>

        <div class="card" v-if="selectedReport === 'general' || selectedReport === 'clientes' || selectedReport === 'categorias'">
          <div class="card-header">
            <h3><i class="bi bi-people"></i> Clientes y Categorías</h3>
          </div>
          <div class="card-body list">
            <div class="list-item">
              <span class="name">Total clientes</span>
              <span class="qty">{{ stats.clientesTotal }}</span>
            </div>
            <div class="list-item">
              <span class="name">Total categorías</span>
              <span class="qty">{{ stats.categoriasTotal }}</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Tabla detallada de Inventario / Servicios -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'inventario' || selectedReport === 'servicios') && topProductos.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-box-seam"></i> Detalle de Inventario / Servicios</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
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

      <!-- Tabla detallada de Pagos / Caja -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'pagos') && pagosRows.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-wallet2"></i> Detalle de Pagos / Caja</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Método</th>
                    <th>Estado</th>
                    <th>Monto</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(p, index) in pagosRows" :key="p.id || index">
                    <td>{{ index + 1 }}</td>
                    <td>{{ p.fecha_pago || '—' }}</td>
                    <td>{{ p.cliente_nombre || p.cliente || '-' }}</td>
                    <td>{{ p.metodo_pago || '—' }}</td>
                    <td>{{ p.estado || '—' }}</td>
                    <td>${{ Number(p.monto || 0).toFixed(2) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- Tabla detallada de Pedidos -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'pedidos') && pedidosRows.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-card-checklist"></i> Detalle de Pedidos</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Proveedor</th>
                    <th>Servicio</th>
                    <th>Fecha Pedido</th>
                    <th>Precio</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(p, index) in pedidosRows" :key="p.id || index">
                    <td>{{ index + 1 }}</td>
                    <td>{{ p.cliente_nombre || '-' }}</td>
                    <td>{{ p.proveedor_nombre || '-' }}</td>
                    <td>{{ p.service_name || p.servicio || '-' }}</td>
                    <td>{{ p.fecha_pedido || '—' }}</td>
                    <td>${{ Number(p.precio_unitario || 0).toFixed(2) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- Tabla detallada de Clientes -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'clientes') && clientesRows.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-people"></i> Detalle de Clientes</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>Cédula</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(c, index) in clientesRows" :key="c.id || index">
                    <td>{{ index + 1 }}</td>
                    <td>{{ c.nombre || c.name || '-' }}</td>
                    <td>{{ c.apellido || c.lastname || '-' }}</td>
                    <td>{{ c.cedula || '—' }}</td>
                    <td>{{ c.telefono || c.phone || '—' }}</td>
                    <td>{{ c.email || '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- Tabla detallada de Categorías -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'categorias') && categoriasRows.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-tags"></i> Detalle de Categorías</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Activa</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(cat, index) in categoriasRows" :key="cat.id || index">
                    <td>{{ index + 1 }}</td>
                    <td>{{ cat.name || '-' }}</td>
                    <td>{{ cat.description || '-' }}</td>
                    <td>{{ (cat.is_active === 0 || cat.is_active === false) ? 'No' : 'Sí' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
      <!-- Tabla detallada de Suscripciones -->
      <section
        v-if="!noData && (selectedReport === 'general' || selectedReport === 'suscripciones') && susRows.length > 0"
        class="table-section extra-table"
      >
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-list-check"></i> Detalle de Suscripciones</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Servicio</th>
                    <th>Plan</th>
                    <th>Estado</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(s, index) in susRows" :key="s.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ s.cliente_nombre || s.cliente || '-' }}</td>
                    <td>{{ s.servicio_nombre || s.servicio || '-' }}</td>
                    <td>{{ s.tipo_plan || '—' }}</td>
                    <td>{{ calcularEstadoSuscripcionPorFechas(s) }}</td>
                    <td>{{ s.fecha_inicio || '—' }}</td>
                    <td>{{ s.fecha_fin || '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
      <div v-if="noData" class="empty-body">
        <i class="bi bi-file-earmark-bar-graph"></i>
        <div class="empty-title">Sé el primero en empezar</div>
        <div class="empty-sub">Aún no hay reportes</div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, onBeforeUnmount, computed, defineAsyncComponent, nextTick, watch } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import { Chart, registerables } from 'chart.js'
import apiClient from '@/apiClient'

Chart.register(...registerables)

const MobileReportes = defineAsyncComponent(() => import('./mobile/Reportes.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileReportes : null)
const handleResize = () => {
  isMobile.value = window.innerWidth <= 992
  // Si estamos en escritorio y los charts existen, forzar redibujado tras cambios de layout
  if (!isMobile.value && (ventasChartInstance || categoriasChartInstance)) {
    nextTick(() => { createCharts() })
  }
}

// Estado vacío global: sin datos para ninguna lista
const noData = computed(() =>
  topProductos.value.length === 0 &&
  topCategorias.value.length === 0 &&
  ventasDiarias.value.length === 0 &&
  alertasStock.value.length === 0
)

const selectedReport = ref('general')
const fechaInicio = ref('')
const fechaFin = ref('')

// Fecha máxima (hoy)
const maxDate = computed(() => {
  const today = new Date()
  return today.toISOString().split('T')[0]
})

// Resumen de métricas globales (inventario + módulos transaccionales)
const stats = reactive({ 
  ventasTotales: '0',          // valor total inventario (aprox)
  totalProductos: 0,           // cantidad de servicios/productos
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

// Datos de inventario/servicios desde /reportes
const topProductos = ref([])
const topCategorias = ref([])      // reservado por si se usa en el futuro
const ventasDiarias = ref([])      // reservado por si se usa en el futuro
const alertasStock = ref([])
const report = reactive({ low: [], out: [], top: [] })

// Datos detallados de otros módulos (para el PDF)
const pagosRows = ref([])
const susRows = ref([])
const pedidosRows = ref([])
const clientesRows = ref([])
const categoriasRows = ref([])

const ventasChart = ref(null)
const categoriasChart = ref(null)
let ventasChartInstance = null
let categoriasChartInstance = null

// Redibujar gráficos cuando cambian los datos base
watch([topProductos, alertasStock], ([prod, alerts]) => {
  if ((prod && prod.length) || (alerts && alerts.length)) {
    nextTick(() => { createCharts() })
  }
})

const printReport = () => {
  window.print()
}

// Redibujar cuando cambia el tipo de reporte (para cambiar el gráfico de módulos)
watch(selectedReport, () => {
  nextTick(() => { createCharts() })
})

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
  // Configurar fechas por defecto (último mes)
  const hoy = new Date()
  const hace30dias = new Date()
  hace30dias.setDate(hoy.getDate() - 30)
  
  fechaFin.value = hoy.toISOString().split('T')[0]
  fechaInicio.value = hace30dias.toISOString().split('T')[0]
  
  // Cargar datos iniciales
  generateReport()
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

const generateReport = async () => {
  // 1) Datos de inventario / servicios desde /reportes
  try {
    const { data } = await apiClient.get('/reportes', { params: { limit: 50 } })
    if (data && data.success) {
      const payload = data.data || {}

      report.low = payload.low_stock || []
      report.out = payload.out_of_stock || []
      report.top = payload.top_value || []

      // KPIs de inventario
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

  // 2) Datos de otros módulos en paralelo (pagos, suscripciones, pedidos, clientes, categorías)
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

  // Gráficos: construir desde report
  nextTick(() => { createCharts() })
}

const createCharts = () => {
  // Destruir gráficos existentes
  if (ventasChartInstance) ventasChartInstance.destroy()
  if (categoriasChartInstance) categoriasChartInstance.destroy()
  
  // Gráfico de Barras: Inventario por servicio (valor)
  if (ventasChart.value) {
    const ctx = ventasChart.value.getContext('2d')
    const labels = report.top.map(t => t.nombre || t.name)
    const dataVals = report.top.map(t => Number(t.valor ?? (t.stock * t.precio) ?? 0))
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
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#ffffff', font: { size: 12 } } } },
        scales: {
          y: { beginAtZero: true, ticks: { color: '#a89bb9' }, grid: { color: 'rgba(189,147,255,0.1)' } },
          x: { ticks: { color: '#a89bb9' }, grid: { color: 'rgba(189,147,255,0.1)' } }
        }
      }
    })
  }
  
  // Gráfico de Torta: depende del tipo de reporte seleccionado
  if (categoriasChart.value) {
    const ctx = categoriasChart.value.getContext('2d')
    let labels = []
    let dataVals = []

    switch (selectedReport.value) {
      case 'servicios': {
        // Distribución de servicios por valor estimado (usa topProductos)
        labels = topProductos.value.map(p => p.nombre)
        dataVals = topProductos.value.map(p => Number(p.ventas || 0))
        break
      }
      case 'pagos': {
        // Distribución de pagos por método de pago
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
        // Suscripciones por estado (vigente, vencida, programada)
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
        // Pedidos por proveedor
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
        // Clientes activos vs inactivos (si no hay campo, todos activos)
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
        // Categorías activas vs inactivas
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
        // Resumen general por módulo con stats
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
        plugins: { legend: { position: 'bottom', labels: { color: '#ffffff', font: { size: 12 }, padding: 12 } } },
      },
    })
  }
}

onMounted(() => { 
  load()
  window.addEventListener('resize', handleResize)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
  if (ventasChartInstance) ventasChartInstance.destroy()
  if (categoriasChartInstance) categoriasChartInstance.destroy()
})
</script>

<style scoped>
.layout {
  width: 100%;
  height: 100vh;
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  overflow: hidden;
}

.page { 
  position: relative; 
  padding: 26px;
  padding-bottom: 40px;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
  box-sizing: border-box;
}
.page::before {
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  background:
    radial-gradient(1200px 600px at 10% 10%, rgba(138,43,226,0.10), transparent 60%),
    radial-gradient(900px 500px at 90% 20%, rgba(189,147,255,0.08), transparent 60%),
    linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.00));
  animation: background-pulse 12s infinite ease-in-out;
  z-index: 0;
}

@keyframes background-pulse {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.02); opacity: 0.85; }
}

.page-header { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
.page-header h1 { margin: 0; font-family: 'Orbitron', monospace; font-size: 1.8rem; color: #ffffff; display: flex; align-items: center; gap: 12px; text-shadow: 0 0 8px rgba(255,255,255,.35); }

.kpis, .grid { position: relative; z-index: 1; }
.btn-export { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; box-shadow: 0 8px 24px rgba(138,43,226,0.25); transition: all .3s ease; }
.btn-export:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(138,43,226,0.35); }

.filters-section { position: relative; z-index: 1; margin-bottom: 24px; }
.filters-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 20px; display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; }
.filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 180px; }
.filter-group label { color: #f0e1ff; font-size: 0.9rem; font-weight: 600; }
.filter-group input, .filter-group select { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.filter-group input:focus, .filter-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.filter-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.filter-group select option { background-color: #140024; color: #ffffff; }
.btn-filter { padding: 10px 20px; background: linear-gradient(135deg, #6B1FA8, #8B5CF6); color: #fff; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all .2s ease; }
.btn-filter:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(138,43,226,0.3); }

.kpis { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 16px; margin-bottom: 26px; }
.kpi { position: relative; background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 18px; box-shadow: 0 10px 28px rgba(138,43,226,0.12), inset 0 0 18px rgba(138,43,226,0.08); backdrop-filter: blur(4px); overflow: hidden; display: flex; align-items: center; gap: 16px; }
.kpi::before { content: ""; position: absolute; inset: 0; border-radius: 16px; pointer-events: none; background: linear-gradient(120deg, transparent 0%, rgba(189,147,255,.18) 50%, transparent 100%); opacity: .35; }
.kpi-icon { width: 50px; height: 50px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #bd93ff; }
.kpi-info { flex: 1; }
.kpi-label { color: #f0e1ff; font-size: 0.86rem; font-weight: 700; letter-spacing: .3px; }
.kpi-value { 
  font-family: 'Orbitron', monospace; 
  font-size: 2rem; 
  color: #ffffff; 
  text-shadow: 0 0 8px rgba(255,255,255,.35), 0 0 16px rgba(255,255,255,.22); 
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 100%;
}

.grid { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(2, minmax(300px, 1fr)); gap: 18px; }
.card { position: relative; background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; overflow: hidden; box-shadow: 0 15px 40px rgba(138,43,226,0.15), inset 0 0 24px rgba(138,43,226,0.06); transition: transform .25s ease, box-shadow .25s ease; }
.card::after { content: ""; position: absolute; inset: 0; pointer-events: none; border-radius: 18px; background: conic-gradient(from 0deg, rgba(138,43,226,.08), rgba(189,147,255,.22), rgba(255,0,255,.18), rgba(189,147,255,.22), rgba(138,43,226,.08)); mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); padding: 2px; opacity: .45; filter: blur(.6px); }
.card:hover { transform: translateY(-4px); box-shadow: 0 25px 55px rgba(138,43,226,0.25), inset 0 0 28px rgba(138,43,226,0.08); }
.card-header { padding: 14px 16px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.card-header h3 { margin: 0; font-family: 'Space Grotesk', sans-serif; color: #ffffff; font-weight: 700; font-size: 1.08rem; display: flex; align-items: center; gap: 8px; text-shadow: 0 0 6px rgba(255,255,255,.25); }
.card-body { padding: 16px; }

.list { display: flex; flex-direction: column; gap: 10px; }
.list-item { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 8px; padding: 12px; border-radius: 12px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.02); transition: background .2s ease, box-shadow .2s ease, transform .2s ease; }
.list-item:hover { background: rgba(189,147,255,0.06); box-shadow: 0 6px 20px rgba(138,43,226,0.25); transform: translateY(-2px); }
.list-item .name { color: #ffffff; font-weight: 600; }
.list-item .qty { color: #a89bb9; font-size: 0.85rem; }
.list-item i { color: #ffffff; }
.empty { color: #a89bb9; text-align: center; padding: 20px; }

/* Empty state (large) */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-body .empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-body .empty-sub { font-size: 1.05rem; color: #c7b8e6; }

.rank { width: 32px; height: 32px; background: linear-gradient(135deg, #4B0082, #6B1FA8); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #ffffff; font-size: 0.9rem; }
.qty.warn { color: #ff8074; font-weight: 700; }

/* Tabla resumen sólo para PDF */
.print-summary {
  display: none;
}

.print-summary-table {
  width: 100%;
  border-collapse: collapse;
  margin: 16px 0;
}

.print-summary-title {
  margin: 0 0 8px;
  font-size: 1.2rem;
}

.print-summary-table th,
.print-summary-table td {
  border: 1px solid #dddddd;
  padding: 6px 8px;
  font-size: 0.9rem;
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

  .layout {
    grid-template-columns: 1fr !important;
  }

  /* Ocultar sidebar, gráficos y botones/controles en impresión */
  :deep(.onoxfri-sidebar),
  .header-actions,
  .filters-section,
  .charts-section,
  .btn-export,
  .btn-filter {
    display: none !important;
  }

  .page {
    padding: 0;
    background: #ffffff !important;
    color: #000000 !important;
  }

  .page::before {
    display: none !important;
  }

  .card,
  .card-header,
  .card-body,
  .table-section,
  .grid,
  .kpis,
  .charts-section {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  /* Mostrar tabla resumen sólo en PDF */
  .print-summary {
    display: block !important;
    margin: 12px 0 20px;
  }

  /* Texto y etiquetas en negro para todo el contenido del reporte */
  .page *,
  .kpi-label,
  .kpi-value,
  .list-item .name,
  .list-item .qty,
  .empty-body,
  .empty-body * {
    color: #000000 !important;
    text-shadow: none !important;
  }

  .providers-table thead {
    background: #f0f0f0 !important;
  }

  .providers-table th,
  .providers-table td {
    color: #000000 !important;
    border-color: #000000 !important;
  }

  .page-header h1,
  .page-header h1.page-title {
    color: #000000 !important;
    text-shadow: none !important;
  }
}

@media (max-width: 1100px) {
  .layout { grid-template-columns: 80px 1fr; }
  .kpis { grid-template-columns: repeat(2, 1fr); }
  .grid { grid-template-columns: 1fr; }
  .span2 { grid-column: auto; }
  .page-header { flex-direction: column; gap: 16px; align-items: flex-start; }
  .filters-card { flex-direction: column; }
}
</style>