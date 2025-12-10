<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="dashboard-shell">
    <Sidebar class="dashboard-sidebar" />

    <main class="page">
      <div class="page-header">
        <h1><i class="bi bi-grid-1x2-fill"></i> Panel Principal</h1>
      </div>

      <section class="kpis">
        <div class="kpi">
          <div class="kpi-label">Servicios</div>
          <div class="kpi-value">{{ stats.totalProductos }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Stock Total</div>
          <div class="kpi-value">{{ stats.stockTotal }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Empresas</div>
          <div class="kpi-value">{{ stats.totalEmpresas }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Valor Inventario</div>
          <div class="kpi-value">{{ stats.valorInventario }}</div>
        </div>
      </section>

      <section class="grid">
        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-graph-up-arrow"></i> Tendencia de Inventario</h3>
          </div>
          <div class="card-body chart-container">
            <div class="chart-wrapper">
              <canvas ref="valueChart"></canvas>
            </div>
            <div class="chart-wrapper">
              <canvas ref="productsChart"></canvas>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-box-seam"></i> Stock de Servicios</h3>
          </div>
          <div class="card-body list">
            <div v-if="productosStock.length === 0" class="empty">Sin datos de stock</div>
            <div v-for="p in productosStock.slice(0,6)" :key="p.id" class="list-item">
              <i class="bi bi-box"></i>
              <span class="name">{{ p.name }}</span>
              <span class="qty">{{ p.stock }} (min {{ p.min_stock }})</span>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-stars"></i> Top Servicios por Valor</h3>
          </div>
          <div class="card-body list">
            <div v-if="topServicios.length === 0" class="empty">Sin datos</div>
            <div v-for="(p, idx) in topServicios" :key="idx" class="list-item">
              <i class="bi bi-star-fill"></i>
              <span class="name">{{ p.name }}</span>
              <span class="qty">${{ p.valor.toFixed(2) }}</span>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h3><i class="bi bi-people"></i> Clientes</h3>
          </div>
          <div class="card-body list">
            <div v-if="clientesCard.length === 0" class="empty">Sin clientes registrados</div>
            <div v-for="c in clientesCard" :key="c.id" class="list-item">
              <i class="bi bi-person-circle"></i>
              <span class="name">{{ c.name }}</span>
              <span class="qty">{{ c.meta }}</span>
            </div>
          </div>
        </div>

        <div class="card span2">
          <div class="card-header">
            <h3><i class="bi bi-clock-history"></i> Actividad Reciente</h3>
          </div>
          <div class="card-body list">
            <div v-for="(a, i) in recentActivity" :key="i" class="list-item">
              <i :class="a.icon"></i>
              <span class="name">{{ a.text }}</span>
              <span class="time">{{ a.time }}</span>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, onBeforeUnmount, onActivated, computed, defineAsyncComponent, nextTick, watch } from 'vue'
import { useRouter } from 'vue-router'
import Sidebar from '@/components/Sidebar.vue'
import { Chart, registerables } from 'chart.js'
import apiClient from '@/apiClient'

Chart.register(...registerables)

const MobileDashboard = defineAsyncComponent(() => import('./mobile/DashboardV2.vue'))

const router = useRouter()

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileDashboard : null)

const handleResize = () => {
  isMobile.value = window.innerWidth <= 992
  // Cuando estamos en escritorio y existen charts, forzar redibujado tras cambios de layout
  if (!isMobile.value && (valueChartInstance || productsChartInstance)) {
    nextTick(() => {
      if (valueChart.value) createValueChart()
      if (productsChart.value) createProductsChart()
    })
  }
}

const stats = reactive({ totalProductos: 0, stockTotal: 0, totalEmpresas: 0, valorInventario: '$0' })
const productosStock = ref([])
const topServicios = ref([])
const clientesCard = ref([])
const valueChart = ref(null)
const productsChart = ref(null)
let valueChartInstance = null
let productsChartInstance = null
const recentActivity = ref([])

// Datos para gráficos provenientes del backend
const chart = reactive({
  valueLabels: [],
  valueSeries: [],
  productsLabels: [],
  productsSeries: [],
})

watch(
  () => [chart.valueSeries, chart.productsSeries],
  ([valSeries, prodSeries]) => {
    if ((valSeries && valSeries.length) || (prodSeries && prodSeries.length)) {
      nextTick(() => {
        if (valueChart.value) createValueChart()
        if (productsChart.value) createProductsChart()
      })
    }
  }
)

const noData = computed(() => {
  const inv = String(stats.valorInventario)
  const invNum = Number(inv.replace(/[^0-9.]/g, '')) || 0
  const kpisEmpty = Number(stats.totalProductos) === 0 && Number(stats.stockTotal) === 0 && Number(stats.totalEmpresas) === 0 && invNum === 0
  const listsEmpty = (productosStock.value?.length || 0) === 0 && (recentActivity.value?.length || 0) === 0
  return kpisEmpty && listsEmpty
})

const createValueChart = () => {
  if (!valueChart.value) return
  
  if (valueChartInstance) {
    valueChartInstance.destroy()
  }

  const ctx = valueChart.value.getContext('2d')
  valueChartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels: chart.valueLabels.length ? chart.valueLabels : ['Inventario'],
      datasets: [
        {
          label: 'Valor Inventario ($)',
          data: chart.valueSeries.length ? chart.valueSeries : [Number(String(stats.valorInventario).replace(/[^0-9.]/g, '')) || 0],
          borderColor: 'rgba(138, 43, 226, 1)',
          backgroundColor: 'rgba(138, 43, 226, 0.15)',
          borderWidth: 3,
          tension: 0.4,
          fill: true,
          pointBackgroundColor: '#8A2BE2',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          align: 'start',
          labels: {
            color: '#ffffff',
            font: {
              family: 'Space Grotesk',
              size: 11
            },
            padding: 8,
            usePointStyle: true
          }
        },
        tooltip: {
          backgroundColor: 'rgba(18, 0, 30, 0.95)',
          titleColor: '#ffffff',
          bodyColor: '#BD93FF',
          borderColor: 'rgba(138, 43, 226, 0.5)',
          borderWidth: 1,
          padding: 10,
          displayColors: true,
          callbacks: {
            label: function(context) {
              return 'Valor: $' + context.parsed.y.toLocaleString()
            }
          }
        }
      },
      scales: {
        x: {
          grid: {
            color: 'rgba(138, 43, 226, 0.1)',
            drawBorder: false
          },
          ticks: {
            color: '#a89bb9',
            font: {
              family: 'Space Grotesk',
              size: 10
            }
          }
        },
        y: {
          grid: {
            color: 'rgba(138, 43, 226, 0.1)',
            drawBorder: false
          },
          ticks: {
            color: '#a89bb9',
            font: {
              family: 'Space Grotesk',
              size: 10
            },
            callback: function(value) {
              return '$' + (value / 1000).toFixed(0) + 'k'
            }
          }
        }
      }
    }
  })
}

const createProductsChart = () => {
  if (!productsChart.value) return
  
  if (productsChartInstance) {
    productsChartInstance.destroy()
  }

  const ctx = productsChart.value.getContext('2d')
  productsChartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: chart.productsLabels.length ? chart.productsLabels : [],
      datasets: [
        {
          label: 'Valor por Servicio ($)',
          data: chart.productsSeries.length ? chart.productsSeries : [],
          backgroundColor: 'rgba(189, 147, 255, 0.6)',
          borderColor: 'rgba(189, 147, 255, 1)',
          borderWidth: 2,
          borderRadius: 6,
          hoverBackgroundColor: 'rgba(189, 147, 255, 0.8)'
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          align: 'start',
          labels: {
            color: '#ffffff',
            font: {
              family: 'Space Grotesk',
              size: 11
            },
            padding: 8,
            usePointStyle: true
          }
        },
        tooltip: {
          backgroundColor: 'rgba(18, 0, 30, 0.95)',
          titleColor: '#ffffff',
          bodyColor: '#BD93FF',
          borderColor: 'rgba(138, 43, 226, 0.5)',
          borderWidth: 1,
          padding: 10,
          displayColors: true,
          callbacks: {
            label: function(context) {
              return 'Servicios: ' + context.parsed.y
            }
          }
        }
      },
      scales: {
        x: {
          grid: {
            color: 'rgba(138, 43, 226, 0.1)',
            drawBorder: false
          },
          ticks: {
            color: '#a89bb9',
            font: {
              family: 'Space Grotesk',
              size: 10
            }
          }
        },
        y: {
          grid: {
            color: 'rgba(138, 43, 226, 0.1)',
            drawBorder: false
          },
          ticks: {
            color: '#a89bb9',
            font: {
              family: 'Space Grotesk',
              size: 10
            },
            stepSize: 20
          }
        }
      }
    }
  })
}

const load = async () => {
  try {
    // KPIs de dashboard
    const dash = await apiClient.get('/dashboard')
    if (dash?.data?.success) {
      const k = dash.data.data.kpis || {}
      stats.totalProductos = Number(k.total || 0)
      stats.totalEmpresas = 1
      const valor = typeof k.valor === 'string' ? k.valor : (Number(k.valor || 0)).toFixed(2)
      stats.valorInventario = `$${valor}`
    }

    // Inventario real de servicios para KPI de stock y card de detalle
    const services = await apiClient.get('/services')
    if (services?.data?.success) {
      const rows = services.data.data || []
      productosStock.value = rows.map(r => ({
        id: r.id,
        name: r.nombre || r.name,
        stock: r.stock,
        min_stock: r.stock_minimo || r.min_stock,
      }))
      const totalStock = rows.reduce((acc, r) => acc + Number(r.stock || 0), 0)
      stats.stockTotal = totalStock
    } else {
      productosStock.value = []
      stats.stockTotal = 0
    }

    // Reportes para gráficos y actividad reciente
    const rep = await apiClient.get('/reportes', { params: { limit: 8 } })
    if (rep?.data?.success) {
      const low = rep.data.data.low_stock || []
      const out = rep.data.data.out_of_stock || []

      // Gráfico de barras y card Top Servicios: usar top_value (valor por producto)
      const top = rep.data.data.top_value || []
      chart.productsLabels = top.map(t => t.nombre || t.name)
      chart.productsSeries = top.map(t => Number(t.valor ?? (t.stock * t.precio) ?? 0))
      topServicios.value = top.slice(0, 5).map(t => ({
        name: t.nombre || t.name,
        valor: Number(t.valor ?? (t.stock * t.precio) ?? 0),
      }))

      // (seguimos usando out_of_stock para actividad reciente, pero el card lateral ahora es de clientes)

      // Gráfico de línea: usar un único punto del backend si no hay serie temporal
      chart.valueLabels = chart.productsLabels.length ? chart.productsLabels.slice(0, Math.min(8, chart.productsLabels.length)) : ['Inventario']
      chart.valueSeries = chart.productsSeries.length ? chart.productsSeries.slice(0, Math.min(8, chart.productsSeries.length)) : [Number(String(stats.valorInventario).replace(/[^0-9.]/g, '')) || 0]

      // Actividad reciente basada en datos reales del backend
      const recent = []
      for (const r of low) recent.push({ icon: 'bi bi-exclamation-triangle', text: `Stock bajo: ${r.nombre || r.name} (${r.stock}/${r.stock_minimo || r.min_stock})`, time: '' })
      for (const r of out) recent.push({ icon: 'bi bi-exclamation-octagon', text: `Sin stock: ${r.nombre || r.name}`, time: '' })
      for (const t of top.slice(0, 3)) recent.push({ icon: 'bi bi-graph-up', text: `Alto valor: ${t.nombre || t.name} ($${Number(t.valor ?? 0).toFixed(2)})`, time: '' })
      recentActivity.value = recent.slice(0, 10)
    } else {
      chart.productsLabels = []
      chart.productsSeries = []
      chart.valueLabels = []
      chart.valueSeries = []
      recentActivity.value = []
    }

    // Clientes para card lateral
    const clientes = await apiClient.get('/clientes')
    if (clientes?.data?.success) {
      const rows = clientes.data.data || clientes.data || []
      clientesCard.value = rows.slice(0, 6).map(r => ({
        id: r.id,
        name: r.nombre || r.name || r.razon_social || 'Cliente',
        meta: r.email || r.correo || r.phone || r.telefono || '',
      }))
    } else {
      clientesCard.value = []
    }
  } catch {
    productosStock.value = []
    topServicios.value = []
    clientesCard.value = []
    chart.productsLabels = []
    chart.productsSeries = []
    chart.valueLabels = []
    chart.valueSeries = []
    recentActivity.value = []
  } finally {
    // Crear gráficas después de cargar datos
    nextTick(() => {
      setTimeout(() => {
        createValueChart()
        createProductsChart()
      }, 150)
    })
  }
}

const refresh = () => {
  load()
}

const go = (name) => router.push({ name })

onMounted(() => {
  load()
  window.addEventListener('resize', handleResize)
})

onActivated(() => {
  // Recrear gráficas cuando el componente se reactiva
  nextTick(() => {
    setTimeout(() => {
      if (valueChart.value) {
        if (valueChartInstance) {
          valueChartInstance.destroy()
          valueChartInstance = null
        }
        createValueChart()
      }
      if (productsChart.value) {
        if (productsChartInstance) {
          productsChartInstance.destroy()
          productsChartInstance = null
        }
        createProductsChart()
      }
    }, 100)
  })
})

onBeforeUnmount(() => {
  if (valueChartInstance) {
    valueChartInstance.destroy()
    valueChartInstance = null
  }
  if (productsChartInstance) {
    productsChartInstance.destroy()
    productsChartInstance = null
  }
  window.removeEventListener('resize', handleResize)
})
</script>

<style scoped>
.dashboard-shell {
  width: 100%;
  height: 100vh;
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  overflow: hidden;
}

.dashboard-sidebar {
  height: 100%;
  width: 260px;
}

.page { 
  position: relative; 
  padding: 26px; 
  padding-bottom: 40px;
  box-sizing: border-box;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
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

.kpis { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 16px; margin-bottom: 26px; }
.kpi {
  position: relative;
  background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%);
  border: 2px solid transparent;
  border-radius: 16px;
  padding: 18px;
  box-shadow: 0 10px 28px rgba(138,43,226,0.12), inset 0 0 18px rgba(138,43,226,0.08);
  backdrop-filter: blur(4px);
  overflow: hidden;
  transition: transform .2s ease, box-shadow .2s ease;
}
.kpi::before {
  content: "";
  position: absolute;
  inset: -2px;
  border-radius: 16px;
  pointer-events: none;
  background: conic-gradient(from var(--angle), transparent 0%, #cba6ff 20%, transparent 40%);
  animation: border-spin 4s linear infinite;
  opacity: 0.8;
}
.kpi:hover { transform: scale(1.03); box-shadow: 0 15px 40px rgba(138,43,226,0.25), inset 0 0 24px rgba(138,43,226,0.12); }

.kpis { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 16px; margin-bottom: 26px; }
.kpi { position: relative; background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 18px; box-shadow: 0 10px 28px rgba(138,43,226,0.12), inset 0 0 18px rgba(138,43,226,0.08); backdrop-filter: blur(4px); overflow: hidden; }
.kpi::before { content: ""; position: absolute; inset: 0; border-radius: 16px; pointer-events: none; background: linear-gradient(120deg, transparent 0%, rgba(189,147,255,.18) 50%, transparent 100%); opacity: .35; }
.kpi-label { color: #f0e1ff; font-size: 0.86rem; font-weight: 700; letter-spacing: .3px; }
.kpi-value { font-family: 'Orbitron', monospace; font-size: 2rem; color: #ffffff; text-shadow: 0 0 8px rgba(255,255,255,.35), 0 0 16px rgba(255,255,255,.22); }
.kpi-value { font-family: 'Orbitron', monospace; font-size: 2rem; color: #ffffff; text-shadow: 0 0 8px rgba(255,255,255,.35), 0 0 16px rgba(255,255,255,.22); }
.kpi-value.warn { color: #ff8074; }

.grid { display: grid; grid-template-columns: repeat(2, minmax(300px, 1fr)); gap: 18px; }
.card { position: relative; background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; overflow: hidden; box-shadow: 0 15px 40px rgba(138,43,226,0.15), inset 0 0 24px rgba(138,43,226,0.06); transition: transform .25s ease, box-shadow .25s ease; }
.card { position: relative; background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; overflow: hidden; box-shadow: 0 15px 40px rgba(138,43,226,0.15), inset 0 0 24px rgba(138,43,226,0.06); transition: transform .25s ease, box-shadow .25s ease; animation: neon-pulse 8s infinite alternate; }
.card::after { content: ""; position: absolute; inset: 0; pointer-events: none; border-radius: 18px; background: conic-gradient(from 0deg, rgba(138,43,226,.08), rgba(189,147,255,.22), rgba(255,0,255,.18), rgba(189,147,255,.22), rgba(138,43,226,.08)); mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); padding: 2px; opacity: .45; filter: blur(.6px); }
.card:hover { transform: translateY(-4px); box-shadow: 0 25px 55px rgba(138,43,226,0.25), inset 0 0 28px rgba(138,43,226,0.08); }
.card:hover::after { transform: rotate(180deg); }
.card-header { padding: 14px 16px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.card-header h3 { margin: 0; font-family: 'Space Grotesk', sans-serif; color: #ffffff; font-weight: 700; font-size: 1.08rem; display: flex; align-items: center; gap: 8px; text-shadow: 0 0 6px rgba(255,255,255,.25); }
.card-body { padding: 16px; }
.card-body.chart-container { display: flex; flex-direction: column; gap: 20px; }
.chart-wrapper { height: 180px; width: 100%; position: relative; }
.card + .card, .span2 { margin-top: 0; }
.span2 { grid-column: span 2; }

.chart-placeholder { height: 280px; display: grid; place-items: center; color: #cfc3ff; border: 1px dashed rgba(189,147,255,0.35); border-radius: 12px; box-shadow: inset 0 0 20px rgba(138,43,226,0.1); text-shadow: 0 0 6px rgba(189,147,255,.6); }

.list { display: flex; flex-direction: column; gap: 10px; }
.list-item { display: grid; grid-template-columns: 20px 1fr auto; align-items: center; gap: 8px; padding: 12px; border-radius: 12px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.02); transition: background .2s ease, box-shadow .2s ease, transform .2s ease; }
.list-item:hover { background: rgba(189,147,255,0.06); box-shadow: 0 6px 20px rgba(138,43,226,0.25); transform: translateY(-2px); }
.list-item .name { color: #ffffff; font-weight: 600; }
.list-item .qty, .list-item .time { color: var(--text-secondary); font-size: 0.85rem; }
.list-item .name { color: #ffffff; font-weight: 600; }
.list-item .qty, .list-item .time { color: #b5a8d1; font-size: 0.85rem; }
.empty { color: var(--text-secondary); text-align: center; padding: 20px; }
.list-item i { color: #ffffff; }
.list-item .name { color: #ffffff; font-weight: 500; }
.list-item .qty, .list-item .time { color: #a89bb9; font-size: 0.85rem; }
.empty { color: #a89bb9; text-align: center; padding: 20px; }

/* Empty state large */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-body .empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-body .empty-sub { font-size: 1.05rem; color: #c7b8e6; }

@keyframes neonPulse { 0%, 100% { box-shadow: 0 10px 35px rgba(138,43,226,0.15), inset 0 0 20px rgba(138,43,226,0.08) } 50% { box-shadow: 0 12px 45px rgba(138,43,226,0.25), inset 0 0 28px rgba(138,43,226,0.12) } }
/* Animations removed for a clean static neon look */
@property --angle { syntax: '<angle>'; inherits: false; initial-value: 0deg; }
@keyframes border-spin {
  to { --angle: 360deg; }
}

@keyframes neon-pulse {
  from { box-shadow: 0 15px 40px rgba(138,43,226,0.15), inset 0 0 24px rgba(138,43,226,0.06); }
  to { box-shadow: 0 15px 45px rgba(138,43,226,0.22), inset 0 0 28px rgba(138,43,226,0.09); }
}

/* --- Neon white overrides to avoid colored blur --- */
:where(.page-header .title h1,
       .card-header h3,
       .kpi-value,
       .list-item .name,
       .list-item i) {
  color: #ffffff !important;
  text-shadow: 0 0 6px rgba(255,255,255,0.28), 0 0 14px rgba(255,255,255,0.18);
}

@media (max-width: 1100px) {
  .dashboard-shell { grid-template-columns: 80px 1fr; }
  .kpis { grid-template-columns: repeat(2, 1fr); }
  .grid { grid-template-columns: 1fr; }
  .span2 { grid-column: auto; }
}
</style>
