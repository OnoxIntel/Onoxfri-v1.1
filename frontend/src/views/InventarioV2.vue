<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <div class="sidebar-col"><Sidebar /></div>
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-clipboard-check"></i> Inventario</h1>
        <div class="header-actions" v-if="rows.length > 0">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input v-model="search" placeholder="Buscar servicio..." />
          </div>
          <button class="btn-export" @click="exportToPdf">
            <i class="bi bi-filetype-pdf"></i> Exportar PDF
          </button>
        </div>
      </div>

      <section class="kpis" v-if="stats.total > 0">
        <div class="kpi"><div class="kpi-label">Total</div><div class="kpi-value">{{ stats.total }}</div></div>
        <div class="kpi"><div class="kpi-label">Stock Bajo</div><div class="kpi-value warn">{{ stats.bajo }}</div></div>
        <div class="kpi"><div class="kpi-label">Sin Stock</div><div class="kpi-value warn">{{ stats.cero }}</div></div>
        <div class="kpi"><div class="kpi-label">Valor</div><div class="kpi-value">${{ stats.valor }}</div></div>
      </section>

      <section class="table-section">
        <div v-if="filtered.length > 0" class="card">
          <div class="card-header"><h3><i class="bi bi-table"></i> Lista</h3></div>
          <div class="card-body">
            <div class="table-container">
              <table class="inv-table">
                <thead>
                  <tr>
                    <th>Código</th>
                    <th>Servicio</th>
                    <th>Categoría</th>
                    <th>Stock</th>
                    <th>Entradas</th>
                    <th>Salidas</th>
                    <th>Mínimo</th>
                    <th>Precio</th>
                    <th>Importe Inventario</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in filtered" :key="row.id">
                    <td>{{ row.codigo }}</td>
                    <td class="name"><i class="bi bi-box"></i> {{ row.nombre }}</td>
                    <td>{{ row.categoria }}</td>
                    <td><span class="stock" :class="stockClass(row)">{{ row.stock }}</span></td>
                    <td class="numeric">
                      <input
                        type="number"
                        class="inv-input"
                        v-model.number="row.entradas"
                        @blur="updateInventoryRow(row)"
                        @keyup.enter="updateInventoryRow(row)"
                      />
                    </td>
                    <td class="numeric">
                      <input
                        type="number"
                        class="inv-input"
                        v-model.number="row.salidas"
                        @blur="updateInventoryRow(row)"
                        @keyup.enter="updateInventoryRow(row)"
                      />
                    </td>
                    <td class="numeric">{{ row.stock_minimo }}</td>
                    <td class="price">${{ row.precio.toFixed(2) }}</td>
                    <td class="numeric">${{ (row.stock * row.precio).toFixed(2) }}</td>
                    <td><span class="badge" :class="row.activo ? 'active' : 'inactive'">{{ row.activo ? 'Activo' : 'Inactivo' }}</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-box-seam"></i>
          <div class="empty-title">Sé el primero en empezar</div>
          <div class="empty-sub">Aún no tienes servicios en inventario</div>
        </div>
      </section>

      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header"><h3>{{ editMode ? 'Editar' : 'Nuevo' }}</h3><button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button></div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-row">
                <div class="form-group"><label>Nombre *</label><input v-model="form.nombre" required /></div>
                <div class="form-group"><label>Precio *</label><input type="number" step="0.01" v-model.number="form.precio" required /></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Stock *</label><input type="number" v-model.number="form.stock" required /></div>
                <div class="form-group"><label>Mínimo *</label><input type="number" v-model.number="form.stock_minimo" required /></div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Categoría *</label>
                  <select v-model="form.category_id" required>
                    <option value="">Seleccionar...</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Proveedor</label>
                  <select v-model="form.supplier_id">
                    <option value="">Sin proveedor</option>
                    <option v-for="prov in providers" :key="prov.id" :value="prov.id">{{ prov.name }}</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group"><label>Activo</label><div class="checkbox-group"><input id="act" type="checkbox" v-model="form.activo" /><label for="act">Activo</label></div></div>
              </div>
              <div class="modal-actions"><button type="button" class="btn-cancel" @click="closeModal">Cancelar</button><button type="submit" class="btn-save"><i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}</button></div>
            </form>
          </div>
        </div>
      </div>

      <div v-if="showDelete" class="modal-overlay" @click.self="showDelete=false">
        <div class="modal modal-small">
          <div class="modal-header danger"><h3>Confirmar</h3></div>
          <div class="modal-body">
            <p>¿Eliminar <strong>{{ toDelete?.nombre }}</strong>?</p>
            <div class="modal-actions"><button class="btn-cancel" @click="showDelete=false">Cancelar</button><button class="btn-delete" @click="doDelete"><i class="bi bi-trash"></i> Eliminar</button></div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, reactive, computed, defineAsyncComponent, onMounted } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import apiClient from '@/apiClient'

const MobileInventario = defineAsyncComponent(() => import('./mobile/InventarioV2.vue'))
const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileInventario : null)
window.addEventListener('resize', () => (isMobile.value = window.innerWidth <= 992))

const search = ref('')
const rows = ref([])
const stats = reactive({ total: 0, bajo: 0, cero: 0, valor: '0.00' })
const providers = ref([])
const categories = ref([])

const filtered = computed(() => {
  if (!search.value) return rows.value
  return rows.value.filter(r => (r.nombre + ' ' + r.categoria).toLowerCase().includes(search.value.toLowerCase()))
})

const load = async () => {
  try { const { data } = await apiClient.get('/services'); rows.value = data && data.success ? (data.data || []) : [] } catch { rows.value = [] }
  finally { computeStats() }
}

const loadProviders = async () => {
  try { const { data } = await apiClient.get('/providers'); providers.value = data && data.success ? (data.data || []) : [] } catch {}
}

const loadCategories = async () => {
  try { const { data } = await apiClient.get('/categories'); categories.value = data && data.success ? (data.data || []) : [] } catch {}
}

const computeStats = () => {
  stats.total = rows.value.length
  stats.bajo = rows.value.filter(r => r.stock > 0 && r.stock <= r.stock_minimo).length
  stats.cero = rows.value.filter(r => r.stock === 0).length
  stats.valor = rows.value.reduce((s, r) => s + r.stock * r.precio, 0).toFixed(2)
}

const showModal = ref(false)
const editMode = ref(false)
const form = reactive({ id: null, nombre: '', precio: 0, stock: 0, stock_minimo: 0, activo: true, supplier_id: null, category_id: null })
const openModal = (row = null) => { if (row) { editMode.value = true; Object.assign(form, { ...row, supplier_id: row.supplier_id ?? null, category_id: row.category_id ?? null }) } else { editMode.value = false; Object.assign(form, { id: null, nombre: '', precio: 0, stock: 0, stock_minimo: 0, activo: true, supplier_id: null, category_id: null }) } ; showModal.value = true }
const closeModal = () => showModal.value = false

const save = async () => { try { if (editMode.value) await apiClient.put('/services', { ...form }, { params: { id: form.id } }); else await apiClient.post('/services', { ...form }); await load(); closeModal() } catch {} }

const updateInventoryRow = async (row) => {
  try {
    await apiClient.put('/services', {
      entradas: row.entradas ?? 0,
      salidas: row.salidas ?? 0,
    }, { params: { id: row.id } })
    await load()
  } catch (e) {
    // opcional: manejar error o revertir cambios
  }
}

const showDelete = ref(false)
const toDelete = ref(null)
const confirmDelete = (row) => { toDelete.value = row; showDelete.value = true }
const doDelete = async () => { try { await apiClient.delete('/services', { params: { id: toDelete.value.id } }); await load() } catch {} finally { showDelete.value = false } }

const stockClass = (r) => r.stock === 0 ? 'out' : (r.stock <= r.stock_minimo ? 'low' : 'ok')

onMounted(() => { load(); loadProviders(); loadCategories() })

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
.sidebar-col {
  width: 260px;
  height: 100vh;
}
.sidebar-col :deep(.onoxfri-sidebar) { height: 100%; overflow-y: auto; }
.page {
  position: relative;
  padding: 24px;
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

.page-header { display:flex; justify-content: space-between; align-items:center; margin-bottom: 16px; position: relative; z-index: 1; }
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
.header-actions { display:flex; gap: 10px; align-items:center; }
.search-box { position:relative; }
.search-box i { position:absolute; left:10px; top:50%; transform: translateY(-50%); color:#a89bb9; }
.search-box input { padding: 8px 12px 8px 32px; border:1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); color:#fff; border-radius:8px; width: 260px; }

.kpis { display:grid; grid-template-columns: repeat(4, minmax(160px,1fr)); gap: 12px; margin-bottom: 16px; position: relative; z-index: 1; }
.kpi { background: rgba(75,0,130,0.15); border:1px solid rgba(138,43,226,0.35); border-radius: 12px; padding: 14px; }
.kpi-label { color:#f0e1ff; font-size: .85rem; font-weight:700; }
.kpi-value { font-family:'Orbitron', monospace; font-size: 1.6rem; color:#fff; }
.kpi-value.warn { color:#ff8074; }

.card { background: rgba(10,0,20,0.85); border:1px solid rgba(138,43,226,0.35); border-radius: 14px; overflow: hidden; position: relative; z-index: 1; }
.card-header { padding: 12px 14px; border-bottom:1px solid rgba(138,43,226,0.35); display:flex; align-items:center; justify-content:space-between; }
.card-body { padding: 14px; }
.table-container { overflow-x:auto; }
.inv-table { width: 100%; border-collapse: collapse; }
.inv-table thead { background: rgba(138,43,226,0.15); }
.inv-table th, .inv-table td { padding: 10px 12px; color:#fff; border-bottom:1px solid rgba(189,147,255,0.15); font-size:0.9rem; }
.inv-table th { text-align:left; font-weight:700; white-space:nowrap; }
.inv-table td { vertical-align: middle; }
.inv-table th:nth-child(1),
.inv-table td:nth-child(1) { width:60px; text-align:right; }
.inv-table th:nth-child(3),
.inv-table td:nth-child(3) { width:140px; }
.inv-table th:nth-child(4),
.inv-table td:nth-child(4),
.inv-table th:nth-child(5),
.inv-table td:nth-child(5),
.inv-table th:nth-child(6),
.inv-table td:nth-child(6),
.inv-table th:nth-child(7),
.inv-table td:nth-child(7),
.inv-table th:nth-child(8),
.inv-table td:nth-child(8),
.inv-table th:nth-child(9),
.inv-table td:nth-child(9) { width:110px; text-align:right; }
.inv-table th:nth-child(10),
.inv-table td:nth-child(10) { width:110px; text-align:center; }
.name { display:flex; align-items:center; gap:8px; font-weight:600; }
.price { color:#a0ff8f; font-weight:600; text-align:right; }
.stock { padding: 3px 8px; border-radius:6px; font-weight:600; }
.stock.ok { background: rgba(160,255,143,0.15); color:#a0ff8f; }
.stock.low { background: rgba(255,200,87,0.15); color:#ffc857; }
.stock.out { background: rgba(255,128,116,0.15); color:#ff8074; }
.badge { padding: 4px 10px; border-radius:12px; font-size:.8rem; font-weight:600; }
.badge.active { background: rgba(160,255,143,0.15); color:#a0ff8f; }
.badge.inactive { background: rgba(255,128,116,0.15); color:#ff8074; }
.numeric { text-align:right; }
.inv-input {
  width: 80px;
  padding: 2px 4px;
  border-radius: 4px;
  border: 1px solid transparent;
  background: transparent;
  color:#fff;
  font-size:0.85rem;
  text-align: right;
}
.inv-input:hover {
  border-color: rgba(189,147,255,0.25);
}
.inv-input:focus {
  outline:none;
  border-color: rgba(189,147,255,0.7);
  background: rgba(30,0,50,0.95);
}
.empty { color:#a89bb9; text-align:center; padding: 24px; }
.empty-state { display:flex; flex-direction:column; align-items:center; gap:8px; }

/* empty state at section body level */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:16px; padding: 80px 28px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 55vh; }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-sub { font-size: 1.05rem; color: #c7b8e6; }

.modal-overlay { position: fixed; inset:0; background: rgba(0,0,0,0.75); display:flex; align-items:center; justify-content:center; z-index:1000; backdrop-filter: blur(4px); }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border:2px solid rgba(138,43,226,0.35); border-radius: 16px; width: 100%; max-width: 600px; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.5); }
.modal-small { max-width: 480px; }
.modal-header { padding: 14px; border-bottom:1px solid rgba(138,43,226,0.35); display:flex; justify-content:space-between; align-items:center; background: linear-gradient(135deg, rgba(189,147,255,0.15), rgba(138,43,226,0.15)); }
.modal-header.danger { background: linear-gradient(135deg, rgba(255,128,116,0.15), rgba(255,80,60,0.15)); }
.btn-close { background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer }
.btn-close:hover { background: rgba(255,255,255,0.1); border-radius: 8px; }
.modal-body { padding: 16px; max-height: calc(90vh - 120px); overflow-y:auto }
.form-row { display:grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group input, .form-group select { padding:10px 12px; border:1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); color:#fff; border-radius:8px; }
.checkbox-group { display:flex; align-items:center; gap:8px }
.modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:16px }
.btn-cancel { padding:10px 16px; border:1px solid rgba(189,147,255,0.35); background:transparent; color:#fff; border-radius:8px; cursor:pointer }
.btn-save { padding:10px 16px; border:none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border-radius:8px; cursor:pointer; font-weight:600 }
.btn-delete { padding:10px 16px; border:none; background: linear-gradient(135deg, #ff5040, #ff8074); color:#fff; border-radius:8px; cursor:pointer; font-weight:600 }

.btn-export {
  padding: 8px 14px;
  border: none;
  background: linear-gradient(135deg, #4B0082, #6B1FA8);
  color: #ffffff;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.9rem;
}

@media (max-width: 992px) {
  .sidebar-col { display:none }
  .layout { grid-template-columns: 1fr }
  .form-row { grid-template-columns: 1fr }
  .search-box input { width: 180px }
}

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .layout {
    grid-template-columns: 1fr !important;
  }

  /* Ocultar sidebar, botones y controles en impresión */
  .sidebar-col,
  :deep(.onoxfri-sidebar),
  .header-actions,
  .btn-export,
  .search-box,
  .modal-overlay {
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

  .kpis,
  .table-section,
  .card,
  .card-header,
  .card-body {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  .inv-table thead {
    background: #f0f0f0 !important;
  }

  .inv-table th,
  .inv-table td {
    color: #000000 !important;
    border-color: #000000 !important;
    padding: 3px 4px !important;
    font-size: 0.7rem !important;
  }

  .page-header h1.page-title,
  .kpi-label,
  .kpi-value {
    color: #000000 !important;
    text-shadow: none !important;
  }

  /* Que los inputs de inventario se vean como texto en el PDF */
  .inv-input {
    border: none !important;
    background: transparent !important;
    color: #000000 !important;
  }
}
</style>
