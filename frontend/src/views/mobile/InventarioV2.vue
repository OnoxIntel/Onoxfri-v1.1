<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-clipboard-check"></i> Inventario</h1>
        <div class="header-actions">
          <button class="btn-add" @click="exportToPdf"><i class="bi bi-filetype-pdf"></i></button>
          <button class="btn-add" @click="openModal()"><i class="bi bi-plus"></i> Nuevo</button>
        </div>
      </div>

      <section class="kpis" v-if="stats.total > 0">
        <div class="kpi"><div class="kpi-label">Total</div><div class="kpi-value">{{ stats.total }}</div></div>
        <div class="kpi"><div class="kpi-label">Bajo</div><div class="kpi-value warn">{{ stats.bajo }}</div></div>
        <div class="kpi"><div class="kpi-label">Sin</div><div class="kpi-value warn">{{ stats.cero }}</div></div>
        <div class="kpi"><div class="kpi-label">Valor</div><div class="kpi-value">${{ stats.valor }}</div></div>
      </section>

      <section class="list">
        <div class="search-box" v-if="rows.length > 0">
          <i class="bi bi-search"></i>
          <input v-model="search" placeholder="Buscar..." />
        </div>

        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-box-seam"></i>
          <div class="empty-title">Sé el primero en empezar</div>
          <div class="empty-sub">Aún no tienes servicios en inventario</div>
        </div>

        <div v-else v-for="row in filtered" :key="row.id" class="card">
          <div class="card-header">
            <div class="title">{{ row.nombre }}</div>
            <span class="badge" :class="row.activo ? 'active' : 'inactive'">{{ row.activo ? 'Activo' : 'Inactivo' }}</span>
          </div>
          <div class="card-body">
            <div class="row"><span class="label">Categoría:</span><span class="value">{{ row.categoria }}</span></div>
            <div class="row"><span class="label">Stock:</span><span class="stock" :class="stockClass(row)">{{ row.stock }} / {{ row.stock_minimo }}</span></div>
            <div class="row"><span class="label">Entradas:</span><span class="value">{{ row.entradas ?? 0 }}</span></div>
            <div class="row"><span class="label">Salidas:</span><span class="value">{{ row.salidas ?? 0 }}</span></div>
            <div class="row"><span class="label">Precio:</span><span class="price">${{ row.precio.toFixed(2) }}</span></div>
            <div class="row"><span class="label">Importe Inventario:</span><span class="value">${{ (row.stock * row.precio).toFixed(2) }}</span></div>
          </div>
          <div class="card-actions">
            <button class="btn-edit" @click="openModal(row)"><i class="bi bi-pencil"></i> Editar</button>
            <button class="btn-delete" @click="confirmDelete(row)"><i class="bi bi-trash"></i> Eliminar</button>
          </div>
        </div>
      </section>

      <!-- Modal -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header"><h3>{{ editMode ? 'Editar' : 'Nuevo' }}</h3><button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button></div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-group"><label>Nombre *</label><input v-model="form.nombre" required /></div>
              <div class="form-row">
                <div class="form-group"><label>Precio *</label><input type="number" step="0.01" v-model.number="form.precio" required /></div>
                <div class="form-group"><label>Mínimo *</label><input type="number" v-model.number="form.stock_minimo" required /></div>
              </div>
              <div class="form-group"><label>Stock *</label><input type="number" v-model.number="form.stock" required /></div>
              <div class="form-group">
                <label>Proveedor</label>
                <select v-model="form.supplier_id">
                  <option value="">Sin proveedor</option>
                  <option v-for="prov in providers" :key="prov.id" :value="prov.id">{{ prov.name }}</option>
                </select>
              </div>
              <div class="form-group"><div class="checkbox-group"><input id="act" type="checkbox" v-model="form.activo" /><label for="act">Activo</label></div></div>
              <div class="modal-actions"><button type="button" class="btn-cancel" @click="closeModal">Cancelar</button><button type="submit" class="btn-save"><i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}</button></div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal eliminar -->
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
import { ref, reactive, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

const search = ref('')
const rows = ref([])
const providers = ref([])
const stats = reactive({ total: 0, bajo: 0, cero: 0, valor: '0.00' })

const filtered = computed(() => {
  if (!search.value) return rows.value
  return rows.value.filter(r => (r.nombre + ' ' + r.categoria).toLowerCase().includes(search.value.toLowerCase()))
})

const load = async () => {
  try { const { data } = await apiClient.get('/services'); rows.value = data && data.success ? (data.data || []) : [] } catch { rows.value = [] }
  finally { computeStats() }
}

const computeStats = () => {
  stats.total = rows.value.length
  stats.bajo = rows.value.filter(r => r.stock > 0 && r.stock <= r.stock_minimo).length
  stats.cero = rows.value.filter(r => r.stock === 0).length
  stats.valor = rows.value.reduce((s, r) => s + r.stock * r.precio, 0).toFixed(2)
}

const showModal = ref(false)
const editMode = ref(false)
const form = reactive({ id: null, nombre: '', precio: 0, stock: 0, stock_minimo: 0, activo: true, supplier_id: null })
const openModal = (row = null) => { if (row) { editMode.value = true; Object.assign(form, { ...row, supplier_id: row.supplier_id ?? null }) } else { editMode.value = false; Object.assign(form, { id: null, nombre: '', precio: 0, stock: 0, stock_minimo: 0, activo: true, supplier_id: null }) } ; showModal.value = true }
const closeModal = () => showModal.value = false

const save = async () => { try { if (editMode.value) await apiClient.put('/services', { ...form }, { params: { id: form.id } }); else await apiClient.post('/services', { ...form }); await load(); closeModal() } catch {} }

const loadProviders = async () => {
  try { const { data } = await apiClient.get('/providers'); providers.value = data && data.success ? (data.data || []) : [] } catch {}
}

const showDelete = ref(false)
const toDelete = ref(null)
const confirmDelete = (row) => { toDelete.value = row; showDelete.value = true }
const doDelete = async () => { try { await apiClient.delete('/services', { params: { id: toDelete.value.id } }); await load() } catch {} finally { showDelete.value = false } }

const stockClass = (r) => r.stock === 0 ? 'out' : (r.stock <= r.stock_minimo ? 'low' : 'ok')

onMounted(() => { load(); loadProviders() })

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
  background: linear-gradient(135deg, #0a0015 0%, #1a0030 50%, #0a0015 100%);
}

.mobile-page {
  position: relative;
  padding: 16px;
  padding-bottom: calc(100px + env(safe-area-inset-bottom)); /* espacio para la downbar */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.page-header { display:flex; justify-content: space-between; align-items:center; margin-bottom: 16px; }
.page-header h1 { margin: 0; color:#fff; display:flex; gap:8px; align-items:center; font-family:'Orbitron', monospace; font-size: clamp(1.1rem, 3.5vw, 1.4rem); }
.header-actions { display:flex; align-items:center; gap:6px; }
.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border:none; padding:8px 12px; border-radius:10px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:4px; }

.kpis { display:grid; grid-template-columns: repeat(auto-fit, minmax(140px,1fr)); gap: 12px; margin-bottom: 16px; }
.kpi { background: rgba(75,0,130,0.15); border:1px solid rgba(138,43,226,0.35); border-radius: 12px; padding: 14px; }
.kpi-label { color:#f0e1ff; font-size: .85rem; font-weight:700; }
.kpi-value { font-family:'Orbitron', monospace; font-size: 1.4rem; color:#fff; }
.kpi-value.warn { color:#ff8074; }

.search-box { position: relative; display:flex; align-items:center; }
.search-box i { position:absolute; left:10px; color:#a89bb9 }
.search-box input { width: 100%; padding: 10px 12px 10px 36px; border:1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); color:#fff; border-radius:8px; }

.list { display:flex; flex-direction:column; gap: 12px; }
.card { background: rgba(10,0,20,0.85); border:1px solid rgba(138,43,226,0.35); border-radius: 12px; overflow: hidden; }
.card-header { padding: 12px 14px; border-bottom:1px solid rgba(138,43,226,0.35); display:flex; align-items:center; justify-content:space-between; }
.card-body { padding: 12px 14px; display:grid; gap: 8px }
.card-body .row { display:flex; justify-content: space-between; font-size: .95rem }
.label { color:#bd93ff; font-weight:600 }
.value { color:#fff }
.price { color:#a0ff8f; font-weight:600 }
.stock { padding: 3px 8px; border-radius:6px; font-weight:600 }
.stock.ok { background: rgba(160,255,143,0.15); color:#a0ff8f }
.stock.low { background: rgba(255,200,87,0.15); color:#ffc857 }
.stock.out { background: rgba(255,128,116,0.15); color:#ff8074 }
.card-actions { display:grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 12px 14px; }
.btn-edit { padding:10px; border:none; background: rgba(138,43,226,0.2); color:#bd93ff; border-radius:8px }
.btn-delete { padding:10px; border:none; background: linear-gradient(135deg, #ff5040, #ff8074); color:#fff; border-radius:8px }

.empty { color:#a89bb9; text-align:center; padding: 24px; }
.empty i { font-size: 2rem; color:#bd93ff; display:block; margin-bottom: 8px }

/* unificado: estado vacío grande */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

.modal-overlay { position: fixed; inset:0; background: rgba(0,0,0,0.75); display:flex; align-items:center; justify-content:center; z-index:1000; padding: 16px; }
.modal { background: rgba(18,0,30,0.98); border:1px solid rgba(138,43,226,0.35); border-radius: 14px; width: 100%; max-width: min(560px, 96vw); overflow: hidden; }
.modal-small { max-width: 480px; }
.modal-header { padding: 14px; border-bottom:1px solid rgba(138,43,226,0.35); display:flex; justify-content:space-between; align-items:center; }
.modal-header.danger { background: linear-gradient(135deg, rgba(255,128,116,0.15), rgba(255,80,60,0.15)); }
.btn-close { background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer }
.modal-body { padding: 16px; max-height: calc(90vh - 120px); overflow-y:auto }
.form-row { display:grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group input { padding:10px 12px; border:1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); color:#fff; border-radius:8px; }
.checkbox-group { display:flex; align-items:center; gap:8px }
.modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:16px }
.btn-cancel { padding:10px 16px; border:1px solid rgba(189,147,255,0.35); background:transparent; color:#fff; border-radius:8px; cursor:pointer }
.btn-save { padding:10px 16px; border:none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border-radius:8px; cursor:pointer; font-weight:600 }

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Ocultar controles interactivos en impresión */
  .header-actions,
  .btn-add,
  .search-box,
  .modal-overlay {
    display: none !important;
  }

  .mobile-layout,
  .mobile-page {
    background: #ffffff !important;
    color: #000000 !important;
  }

  .page-header h1,
  .kpi-label,
  .kpi-value,
  .label,
  .value,
  .price,
  .stock,
  .badge,
  .empty-title,
  .empty-sub {
    color: #000000 !important;
    text-shadow: none !important;
  }

  .kpi,
  .list,
  .card,
  .card-header,
  .card-body,
  .card-actions {
    background: #ffffff !important;
    border-color: #000000 !important;
    box-shadow: none !important;
  }

  .empty-body {
    background: #ffffff !important;
    border-color: #000000 !important;
  }
}

</style>
