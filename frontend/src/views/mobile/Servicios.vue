<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <div class="page-header-main">
          <h1><i class="bi bi-broadcast"></i> Servicios</h1>
          <div class="header-actions">
            <button class="btn-add-header" @click="openModal()">
              <i class="bi bi-plus"></i>
            </button>
            <button class="btn-add-header" @click="exportToPdf()">
              <i class="bi bi-filetype-pdf"></i>
            </button>
          </div>
        </div>
        <div class="search-box">
          <i class="bi bi-search"></i>
          <input type="text" v-model="searchQuery" placeholder="Buscar..." />
        </div>
      </div>

      <section class="kpis" v-if="stats.totalServicios > 0">
        <div class="kpi">
          <div class="kpi-label">Total</div>
          <div class="kpi-value">{{ stats.totalServicios }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Stock Bajo</div>
          <div class="kpi-value warn">{{ stats.stockBajo }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Categorías</div>
          <div class="kpi-value">{{ stats.totalCategorias }}</div>
        </div>
        <div class="kpi">
          <div class="kpi-label">Valor</div>
          <div class="kpi-value">{{ stats.valorTotal }}</div>
        </div>
      </section>

      <section class="services-list">
        <div v-if="filteredServicios.length === 0" class="empty-body">
          <i class="bi bi-broadcast"></i>
          <div class="empty-title">Sé el primero en empezar</div>
          <div class="empty-sub">Aún no tienes servicios registrados</div>
        </div>
        <div v-else v-for="servicio in filteredServicios" :key="servicio.id" class="service-card">
          <div class="service-header">
            <div class="service-info">
              <h3>{{ servicio.nombre }}</h3>
              <span class="code">{{ servicio.codigo }}</span>
              <span class="category">{{ servicio.categoria }}</span>
            </div>
            <span class="badge" :class="servicio.activo ? 'active' : 'inactive'">
              {{ servicio.activo ? 'Activo' : 'Inactivo' }}
            </span>
          </div>
          <div class="service-body">
            <div class="info-row">
              <span class="label">Precio:</span>
              <span class="price">${{ servicio.precio.toFixed(2) }}</span>
            </div>
            <div class="info-row">
              <span class="label">Stock:</span>
              <span class="stock" :class="{ 'low': servicio.stock < servicio.stock_minimo }">
                {{ servicio.stock }} unidades
              </span>
            </div>
          </div>
          <div class="service-actions">
            <button class="btn-edit" @click="openModal(servicio)">
              <i class="bi bi-pencil"></i> Editar
            </button>
            <button class="btn-delete" @click="confirmDelete(servicio)">
              <i class="bi bi-trash"></i> Eliminar
            </button>
          </div>
        </div>
      </section>

      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editMode ? 'Editar Servicio' : 'Nuevo Servicio' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="saveService">
              <div class="form-group">
                <label>Código *</label>
                <input type="text" v-model="form.codigo" required />
              </div>
              <div class="form-group">
                <label>Nombre *</label>
                <input type="text" v-model="form.nombre" required />
              </div>
              <div class="form-group">
                <label>Categoría *</label>
                <select v-model="form.categoria" required>
                  <option value="">Seleccionar...</option>
                  <option value="Streaming">Streaming</option>
                  <option value="Suscripción">Suscripción</option>
                  <option value="PPV">Pago por evento</option>
                  <option value="Otro">Otro</option>
                </select>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Precio *</label>
                  <input type="number" step="0.01" v-model.number="form.precio" required />
                </div>
                <div class="form-group">
                  <label>Stock *</label>
                  <input type="number" v-model.number="form.stock" required readonly />
                </div>
              </div>
              <div class="form-group">
                <label>Stock Mínimo *</label>
                <input type="number" v-model.number="form.stock_minimo" required />
              </div>
              <div class="form-group">
                <div class="checkbox-group">
                  <input type="checkbox" id="activo" v-model="form.activo" />
                  <label for="activo">Servicio Activo</label>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save">
                  {{ editMode ? 'Actualizar' : 'Guardar' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3>Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar <strong>{{ serviceToDelete?.nombre }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete-confirm" @click="deleteService">Eliminar</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, computed } from 'vue'
import apiClient from '@/apiClient'

const stats = reactive({ totalServicios: 0, stockBajo: 0, totalCategorias: 0, valorTotal: '$0' })
const servicios = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const serviceToDelete = ref(null)
const form = reactive({ id: null, codigo: '', nombre: '', categoria: '', precio: 0, stock: 0, stock_minimo: 5, activo: true })

const filteredServicios = computed(() => {
  if (!searchQuery.value) return servicios.value
  return servicios.value.filter(s => 
    s.nombre.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    s.categoria.toLowerCase().includes(searchQuery.value.toLowerCase())
  )
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/services')
    if (data && data.success) {
      servicios.value = Array.isArray(data.data) ? data.data : []
    } else {
      servicios.value = []
    }
  } catch (e) {
    servicios.value = []
  } finally {
    updateStats()
  }
}

const updateStats = () => {
  stats.totalServicios = servicios.value.length
  stats.stockBajo = servicios.value.filter(s => s.stock < s.stock_minimo).length
  stats.totalCategorias = new Set(servicios.value.map(s => s.categoria)).size
  stats.valorTotal = '$' + servicios.value.reduce((sum, s) => sum + (s.precio * s.stock), 0).toFixed(2)
}

const openModal = (servicio = null) => {
  if (servicio) {
    editMode.value = true
    Object.assign(form, { ...servicio })
  } else {
    editMode.value = false
    Object.assign(form, { id: null, codigo: '', nombre: '', categoria: '', precio: 0, stock: 0, stock_minimo: 5, activo: true })
  }
  showModal.value = true
}

const closeModal = () => { showModal.value = false }

const saveService = async () => {
  try {
    if (editMode.value) {
      await apiClient.put(`/services`, { ...form }, { params: { id: form.id } })
    } else {
      await apiClient.post(`/services`, { ...form })
    }
    await load()
    closeModal()
  } catch (e) {}
}


const confirmDelete = (servicio) => {
  serviceToDelete.value = servicio
  showDeleteModal.value = true
}

const deleteService = async () => {
  try {
    await apiClient.delete(`/services`, { params: { id: serviceToDelete.value.id } })
    await load()
  } catch (e) {
  } finally {
    showDeleteModal.value = false
  }
}

onMounted(() => { load() })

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
  position: relative;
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
.page-header { margin-bottom: 16px; }
.page-header-main { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px; }
.page-header h1 { margin: 0; font-family: 'Orbitron', monospace; font-size: 1.5rem; color: #ffffff; display: flex; align-items: center; gap: 8px; }
.btn-add-header { width:40px; height:40px; border-radius:10px; border:1px solid rgba(189,147,255,0.4); background:rgba(138,43,226,0.25); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.3rem; cursor:pointer; box-shadow:0 4px 14px rgba(138,43,226,0.4); }
.btn-add-header:active { transform:scale(0.96); }
.search-box { position: relative; }
.search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #a89bb9; }
.search-box input { width: 100%; padding: 10px 12px 10px 36px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.kpis { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 20px; }
.kpi { background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%); border: 2px solid rgba(138,43,226,0.35); border-radius: 12px; padding: 12px; }
.kpi-label { color: #f0e1ff; font-size: 0.7rem; font-weight: 700; margin-bottom: 4px; }
.kpi-value { font-family: 'Orbitron', monospace; font-size: 1.3rem; color: #ffffff; }
.kpi-value.warn { color: #ff8074; }
.services-list { display: flex; flex-direction: column; gap: 12px; }
.service-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 14px; padding: 14px; }
.service-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
.service-info h3 { margin: 0 0 4px 0; color: #ffffff; font-size: 1rem; }
.category { color: #a89bb9; font-size: 0.8rem; }
.badge { padding: 4px 10px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; }
.badge.active { background: rgba(160,255,143,0.15); color: #a0ff8f; }
.badge.inactive { background: rgba(255,128,116,0.15); color: #ff8074; }
.service-body { margin-bottom: 12px; }
.info-row { display: flex; justify-content: space-between; margin-bottom: 8px; }
.label { color: #a89bb9; font-size: 0.85rem; }
.price { color: #a0ff8f; font-weight: 600; }
.stock { color: #a0ff8f; font-weight: 600; }
.stock.low { color: #ff8074; }
.service-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.btn-edit, .btn-delete { padding: 8px; border: none; border-radius: 8px; font-weight: 600; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
.btn-edit { background: rgba(138,43,226,0.2); color: #bd93ff; }
.btn-delete { background: rgba(255,128,116,0.15); color: #ff8074; }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display:flex; align-items:center; justify-content:center; z-index:1000; padding:16px; }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; width: 100%; max-width: 500px; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.5); }
.modal-small { max-width: 420px; }
.modal-header { padding:16px; border-bottom:1px solid rgba(138,43,226,0.3); display:flex; justify-content:space-between; align-items:center; }
.modal-header.danger { background: linear-gradient(135deg, rgba(255,128,116,0.15), rgba(255,80,60,0.15)); }
.modal-header h3 { margin:0; color:#ffffff; font-size:1.1rem; display:flex; align-items:center; gap:8px; }
.btn-close { background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer; }
.btn-close:hover { background:rgba(255,255,255,0.1); border-radius:10px; }
.modal-body { padding:16px; max-height:calc(90vh - 120px); overflow-y:auto; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; color: #f0e1ff; font-size: 0.9rem; font-weight: 600; margin-bottom: 6px; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.95rem; box-sizing: border-box; }
.form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.95rem; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.checkbox-group { display: flex; align-items: center; gap: 8px; }
.checkbox-group input[type="checkbox"] { width: 20px; height: 20px; }
.modal-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
.btn-cancel { padding: 12px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; font-weight: 600; }
.btn-save { padding: 12px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; font-weight: 600; }
.btn-delete-confirm { padding: 12px; border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; border-radius: 8px; font-weight: 600; }
.warning-text { color: #ff8074; font-size: 0.85rem; margin-top: 8px; }
.empty { text-align: center; padding: 40px 20px; color: #a89bb9; }
.empty i { font-size: 3rem; margin-bottom: 12px; display: block; color: #bd93ff; }

/* unificado: estado vacío grande */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

@media print {
  body {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  /* Ocultar controles interactivos en impresión */
  .header-actions,
  .btn-add-header,
  .search-box,
  .service-actions,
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
  .service-info h3,
  .category,
  .label,
  .price,
  .stock,
  .badge,
  .empty-title,
  .empty-sub {
    color: #000000 !important;
    text-shadow: none !important;
  }

  .kpi,
  .services-list,
  .service-card,
  .service-header,
  .service-body {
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
