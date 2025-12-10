<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-cash-stack"></i> Caja</h1>
        <button class="btn-add" @click="exportToPdf">
          <i class="bi bi-filetype-pdf"></i>
        </button>
      </div>

      <section class="list-section">
        <div class="search-box" v-if="movimientos.length > 0">
          <i class="bi bi-search"></i>
          <input v-model="searchQuery" placeholder="Buscar movimiento..." />
        </div>

        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-cash-stack"></i>
          <div class="empty-title">Aún no hay movimientos en caja</div>
          <div class="empty-sub">Registra pedidos para ver sus impactos en caja</div>
        </div>

        <div v-else>
          <div class="movements-list">
            <div v-for="m in filtered" :key="m.id" class="movement-card">
              <div class="movement-header">
                <div class="movement-title">
                  <i class="bi bi-box"></i>
                  <div>
                    <div class="client-name">{{ m.cliente || 'Sin cliente' }}</div>
                    <div class="service-name">{{ m.servicio || 'Sin servicio' }}</div>
                  </div>
                </div>
                <div class="movement-date">{{ m.fecha || 'Sin fecha' }}</div>
              </div>
              <div class="movement-body">
                <div class="row"><span class="label">Cuenta:</span><span class="value">{{ m.cuenta }}</span></div>
                <div class="row"><span class="label">Detalle:</span><span class="value">{{ m.detalle }}</span></div>
                <div class="row total-row"><span class="label">Monto:</span><span class="value total-amount">${{ m.monto.toFixed(2) }}</span></div>
              </div>
            </div>
          </div>
          <div class="total-services" v-if="filtered.length > 0">
            <div class="row total-row">
              <span class="label">Total servicios:</span>
              <span class="value total-amount">${{ totalMonto.toFixed(2) }}</span>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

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
  padding: 16px;
  padding-bottom: 100px; /* espacio para la downbar */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.page-header { display:flex; justify-content: space-between; align-items:center; margin-bottom: 16px; }
.page-header h1 { margin: 0; font-family:'Orbitron', monospace; font-size: 1.5rem; color:#fff; display:flex; align-items:center; gap:8px; }
.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; border: none; padding: 8px 12px; border-radius: 10px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 4px; font-size: 0.85rem; }

.search-box { position: relative; display:flex; align-items:center; margin-bottom: 12px; }
.search-box i { position:absolute; left:10px; color:#a89bb9 }
.search-box input { width:100%; padding:8px 10px 8px 32px; border:1px solid rgba(189,147,255,0.25); background:rgba(255,255,255,0.05); color:#fff; border-radius:8px; }

.movements-list { display:flex; flex-direction:column; gap:12px; }
.movement-card { background: rgba(18,0,30,0.9); border:1px solid rgba(138,43,226,0.35); border-radius:12px; padding:12px; }
.movement-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px; gap:8px; }
.movement-title { display:flex; gap:8px; align-items:flex-start; color:#fff; }
.movement-title i { color:#bd93ff; margin-top:2px; }
.client-name { font-weight:600; }
.service-name { font-size:0.85rem; color:#a89bb9; }
.movement-date { font-size:0.8rem; color:#c7b8e6; }

.movement-body { display:flex; flex-direction:column; gap:6px; }
.row { display:flex; justify-content:space-between; font-size:0.85rem; }
.label { color:#bd93ff; font-weight:600; }
.value { color:#fff; }
.amount-debit { color:#ffdd8a; font-weight:600; }
.amount-credit { color:#a0ff8f; font-weight:600; }
.total-row .label { color:#ffffff; }
.total-amount { color:#a0ff8f; font-weight:700; }

.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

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

  /* Ocultar controles interactivos en el PDF */
  .page-header .btn-add,
  .search-box {
    display: none !important;
  }

  .mobile-page {
    padding: 0;
    background: #ffffff !important;
    color: #000000 !important;
    overflow: visible;
  }

  .movement-card,
  .total-services,
  .empty-body {
    background: #ffffff !important;
    border-color: #000000 !important;
  }

  .page-header h1,
  .client-name,
  .service-name,
  .movement-date,
  .label,
  .value,
  .total-amount {
    color: #000000 !important;
  }
}
</style>
