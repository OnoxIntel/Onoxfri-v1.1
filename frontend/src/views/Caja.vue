<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-cash-stack"></i> Caja</h1>
        <div class="header-actions">
          <div class="search-box" v-if="movimientos.length > 0">
            <i class="bi bi-search"></i>
            <input type="text" v-model="searchQuery" placeholder="Buscar proveedor..." />
          </div>
          <button class="btn-add" @click="exportToPdf">
            <i class="bi bi-filetype-pdf"></i> Exportar PDF
          </button>
        </div>
      </div>

      <section class="table-section">
        <div v-if="filtered.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Movimientos de Caja</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>Cliente</th>
                    <th>Servicio</th>
                    <th>Fecha</th>
                    <th>Cuenta</th>
                    <th>Detalle</th>
                    <th>Monto</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="m in filtered" :key="m.id">
                    <td>{{ m.cliente }}</td>
                    <td class="provider-name">
                      <i class="bi bi-box"></i>
                      {{ m.servicio }}
                    </td>
                    <td>{{ m.fecha }}</td>
                    <td>{{ m.cuenta }}</td>
                    <td>{{ m.detalle }}</td>
                    <td>{{ m.monto.toFixed(2) }}</td>
                  </tr>
                  <tr v-if="filtered.length > 0" class="total-row">
                    <td colspan="6" class="total-cell">
                      <span class="total-label">Total servicios:</span>
                      <span class="total-value">{{ totalMonto.toFixed(2) }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-cash-stack"></i>
          <div class="empty-title">Aún no hay movimientos en caja</div>
          <div class="empty-sub">Registra pedidos para ver sus impactos en caja</div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, computed, defineAsyncComponent, onMounted } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import apiClient from '@/apiClient'

const MobileCaja = defineAsyncComponent(() => import('./mobile/Caja.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileCaja : null)
window.addEventListener('resize', () => { isMobile.value = window.innerWidth <= 992 })

const movimientos = ref([])
const searchQuery = ref('')
const filtered = computed(() => {
  if (!searchQuery.value) return movimientos.value
  const q = searchQuery.value.toLowerCase()
  return movimientos.value.filter(m =>
    (m.cliente || '').toLowerCase().includes(q) ||
    (m.servicio || '').toLowerCase().includes(q) ||
    (m.cuenta || '').toLowerCase().includes(q) ||
    (m.detalle || '').toLowerCase().includes(q)
  )
})

const totalMonto = computed(() => {
  return filtered.value.reduce((sum, m) => sum + Number(m.monto || 0), 0)
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/pedidos')
    const rows = data && data.success ? (data.data || []) : []
    movimientos.value = rows.map(r => {
      const fecha = r.fecha_pedido || r.fecha_entrega || null
      const monto = Number(r.precio_unitario || 0)
      return {
        id: r.id,
        cliente: r.cliente_nombre || '',
        servicio: r.service_nombre || '',
        fecha,
        cuenta: 'Ventas de servicios',
        detalle: `Pedido #${r.id} – ${r.service_nombre || ''}`.trim(),
        monto,
      }
    })
  } catch {
    movimientos.value = []
  }
}

onMounted(() => load())

const exportToPdf = () => {
  window.print()
}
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
.page-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.page-header h1.page-title {
  margin: 0;
  font-family: 'Orbitron', monospace;
  font-size: 1.8rem;
  color: #ffffff;
  display: flex;
  align-items: center;
  gap: 12px;
  text-shadow: 0 0 8px rgba(255,255,255,.35), 0 0 16px rgba(255,255,255,.22);
}
.page-header-left { display: flex; align-items: center; gap: 12px; }
.header-actions { display: flex; align-items: center; gap: 12px; }
.search-box { position: relative; display: flex; align-items: center; }
.search-box i { position: absolute; left: 12px; color: #a89bb9; }
.search-box input { padding: 8px 12px 8px 36px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.9rem; width: 250px; }

.table-section { position: relative; z-index: 1; margin-top: 20px; }
.card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; overflow: hidden; }
.card-header { padding: 14px 16px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); }
.card-header h3 { margin: 0; color: #ffffff; font-weight: 700; font-size: 1.08rem; display: flex; align-items: center; gap: 8px; }
.card-body { padding: 16px; }

.table-container { overflow-x: auto; }
.providers-table { width: 100%; border-collapse: collapse; }
.providers-table thead { background: rgba(138,43,226,0.15); }
.providers-table th { padding: 14px; text-align: left; color: #f0e1ff; font-weight: 700; font-size: 0.9rem; border-bottom: 2px solid rgba(138,43,226,0.3); }
.providers-table td { padding: 14px; color: #ffffff; font-size: 0.9rem; border-bottom: 1px solid rgba(189,147,255,0.15); }
.provider-name { display: flex; align-items: center; gap: 8px; font-weight: 600; }

.total-row .total-cell {
  text-align: right;
  font-weight: 600;
}

.total-row .total-label {
  opacity: 0.9;
}

.total-row .total-value {
  margin-left: 12px;
}

.actions { display: flex; gap: 8px; }
.btn-icon { width: 32px; height: 32px; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .2s ease; }
.btn-icon.edit { background: rgba(138,43,226,0.2); color: #bd93ff; }
.btn-icon.delete { background: rgba(255,128,116,0.15); color: #ff8074; }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display: flex; align-items: center; justify-content: center; z-index: 1000; backdrop-filter: blur(4px); }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; width: 90%; max-width: 640px; max-height: 90vh; overflow: hidden; }
.modal-small { max-width: 450px; }
.modal-header { padding: 20px; border-bottom: 1px solid rgba(138,43,226,0.3); display: flex; justify-content: space-between; align-items: center; }
.btn-close { background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; width: 32px; height: 32px; border-radius: 8px; }
.modal-body { padding: 24px; max-height: calc(90vh - 140px); overflow-y: auto; }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.form-group { margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px; }
.form-group label { color: #f0e1ff; font-size: 0.9rem; font-weight: 600; }
.form-group input, .form-group select { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.form-group select option { background-color: #140024; color: #ffffff; }
.checkbox-group { display: flex; align-items: center; gap: 8px; margin-top: 8px; }

.modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
.btn-cancel { padding: 10px 20px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; }
.btn-save { padding: 10px 20px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.btn-add { padding: 10px 14px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 10px; cursor: pointer; font-weight: 700; display: flex; align-items: center; gap: 8px; box-shadow: 0 8px 20px rgba(138,43,226,0.25); transition: transform .12s ease, box-shadow .2s ease; }
.btn-add:hover { box-shadow: 0 10px 26px rgba(138,43,226,0.35); }
.btn-add:active { transform: translateY(1px); }
.btn-delete { padding: 10px 20px; border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.warning-text { color: #ff8074; font-size: 0.9rem; margin-top: 8px; }

@media (max-width: 1100px) { .layout { grid-template-columns: 80px 1fr; } .form-row { grid-template-columns: 1fr; } }

/* Estado vacío */
.empty-state { display: flex; flex-direction: column; align-items: center; gap: 8px; }
.empty-state i { font-size: 1.8rem; color: #bd93ff; }
.empty-title { color: #ffffff; font-weight: 700; }
.empty-sub { color: #a89bb9; font-size: 0.9rem; }

/* Estado vacío grande unificado */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-body .empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-body .empty-sub { font-size: 1.05rem; color: #c7b8e6; }

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .layout {
    grid-template-columns: 1fr !important;
  }

  /* Ocultar sidebar y botones/controles en impresión */
  :deep(.onoxfri-sidebar),
  .header-actions,
  .btn-add,
  .actions,
  .search-box {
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
  .table-section {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  .providers-table thead {
    background: #f0f0f0 !important;
  }

  .providers-table th,
  .providers-table td {
    color: #000000 !important;
    border-color: #000000 !important;
  }

  .page-header h1.page-title {
    color: #000000 !important;
    text-shadow: none !important;
  }
}
</style>
