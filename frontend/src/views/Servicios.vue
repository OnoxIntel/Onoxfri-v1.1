<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1><i class="bi bi-broadcast"></i> Gestión de Servicios</h1>
        <button class="btn-add" @click="openModal()">
          <i class="bi bi-plus-circle"></i> Nuevo Servicio
        </button>
      </div>

      <section class="kpis" v-if="stats.totalServicios > 0">
        <div class="kpi">
          <div class="kpi-label">Total Servicios</div>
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
          <div class="kpi-label">Valor Total</div>
          <div class="kpi-value">{{ stats.valorTotal }}</div>
        </div>
      </section>

      <section class="table-section">
        <div v-if="filteredServicios.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Servicios</h3>
            <div class="search-box">
              <i class="bi bi-search"></i>
              <input type="text" v-model="searchQuery" placeholder="Buscar servicio..." />
            </div>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="services-table">
                <thead>
                  <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="servicio in filteredServicios" :key="servicio.id">
                    <td>{{ servicio.codigo }}</td>
                    <td class="service-name">
                      <i class="bi bi-broadcast"></i>
                      {{ servicio.nombre }}
                    </td>
                    <td>{{ servicio.categoria }}</td>
                    <td class="price">${{ servicio.precio.toFixed(2) }}</td>
                    <td>
                      <span class="stock" :class="{ 'low': servicio.stock < servicio.stock_minimo }">
                        {{ servicio.stock }}
                      </span>
                    </td>
                    <td>
                      <span class="badge" :class="servicio.activo ? 'active' : 'inactive'">
                        {{ servicio.activo ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="actions">
                      <button class="btn-icon edit" @click="openModal(servicio)" title="Editar">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button class="btn-icon delete" @click="confirmDelete(servicio)" title="Eliminar">
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-broadcast"></i>
          <div class="empty-title">Sé el primero en empezar</div>
          <div class="empty-sub">Aún no tienes servicios registrados</div>
        </div>
      </section>

      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>
              <i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i>
              {{ editMode ? 'Editar Servicio' : 'Nuevo Servicio' }}
            </h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="saveService">
              <div class="form-row">
                <div class="form-group">
                  <label>Código *</label>
                  <input type="text" v-model="form.codigo" required />
                </div>
                <div class="form-group">
                  <label>Nombre *</label>
                  <input type="text" v-model="form.nombre" required />
                </div>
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
                  <label>Precio *</label>
                  <input type="number" step="0.01" v-model.number="form.precio" required />
                </div>
                <div class="form-group">
                  <label>Stock *</label>
                  <input type="number" v-model.number="form.stock" required :readonly="editMode" />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Stock Mínimo *</label>
                  <input type="number" v-model.number="form.stock_minimo" required />
                </div>
                <div class="form-group">
                  <label>Estado</label>
                  <div class="checkbox-group">
                    <input type="checkbox" id="activo" v-model="form.activo" />
                    <label for="activo">Activo</label>
                  </div>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save">
                  <i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}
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
            <h3><i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar <strong>{{ serviceToDelete?.nombre }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete" @click="deleteService">
                <i class="bi bi-trash"></i> Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted, onBeforeUnmount, computed, defineAsyncComponent } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import apiClient from '@/apiClient'

const MobileServicios = defineAsyncComponent(() => import('./mobile/Servicios.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileServicios : null)
const handleResize = () => { isMobile.value = window.innerWidth <= 992 }

const stats = reactive({ totalServicios: 0, stockBajo: 0, totalCategorias: 0, valorTotal: '$0' })
const servicios = ref([])
const categories = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const serviceToDelete = ref(null)
const form = reactive({ id: null, codigo: '', nombre: '', category_id: null, precio: 0, stock: 0, stock_minimo: 5, activo: true })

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

const loadCategories = async () => {
  try {
    const { data } = await apiClient.get('/categories')
    if (data && data.success) {
      categories.value = data.data
    }
  } catch {}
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
    Object.assign(form, {
      id: servicio.id,
      codigo: servicio.codigo ?? '',
      nombre: servicio.nombre,
      category_id: servicio.category_id ?? null,
      precio: servicio.precio,
      stock: servicio.stock,
      stock_minimo: servicio.stock_minimo,
      activo: servicio.activo,
    })
  } else {
    editMode.value = false
    Object.assign(form, { id: null, codigo: '', nombre: '', category_id: null, precio: 0, stock: 0, stock_minimo: 5, activo: true })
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
  } catch (e) {
    // opcional: manejar error
  }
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
    // opcional: manejar error
  } finally {
    showDeleteModal.value = false
  }
}

onMounted(() => { load(); loadCategories(); window.addEventListener('resize', handleResize) })
onBeforeUnmount(() => window.removeEventListener('resize', handleResize))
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
@keyframes background-pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.85; } }
.page-header { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
.page-header h1 { margin: 0; font-family: 'Orbitron', monospace; font-size: 1.8rem; color: #ffffff; display: flex; align-items: center; gap: 12px; text-shadow: 0 0 8px rgba(255,255,255,.35); }
.kpis, .table-section { position: relative; z-index: 1; }
.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; box-shadow: 0 8px 24px rgba(138,43,226,0.25); transition: all .3s ease; }
.btn-add:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(138,43,226,0.35); }
.kpis { display: grid; grid-template-columns: repeat(4, minmax(180px, 1fr)); gap: 16px; margin-bottom: 26px; width: 100%; }
.kpi { background: radial-gradient(120% 120% at 100% 0%, rgba(138,43,226,0.08), rgba(75,0,130,0.06) 40%, rgba(0,0,0,0.2) 100%); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 18px; box-shadow: 0 10px 28px rgba(138,43,226,0.12), inset 0 0 18px rgba(138,43,226,0.08); backdrop-filter: blur(4px); overflow: hidden; }
.kpi::before { content: ""; position: absolute; inset: 0; border-radius: 16px; pointer-events: none; background: linear-gradient(120deg, transparent 0%, rgba(189,147,255,.18) 50%, transparent 100%); opacity: .35; }
.kpi-label { color: #f0e1ff; font-size: 0.86rem; font-weight: 700; letter-spacing: .3px; }
.kpi-value { font-family: 'Orbitron', monospace; font-size: 2rem; color: #ffffff; text-shadow: 0 0 8px rgba(255,255,255,.35), 0 0 16px rgba(255,255,255,.22); }
.kpi-value.warn { color: #ff8074; }
.table-section { margin-top: 20px; }
.card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; overflow: hidden; box-shadow: 0 15px 40px rgba(138,43,226,0.15), inset 0 0 24px rgba(138,43,226,0.06); }
.card-header { padding: 14px 16px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); display: flex; justify-content: space-between; align-items: center; }
.card-header h3 { margin: 0; font-family: 'Space Grotesk', sans-serif; color: #ffffff; font-weight: 700; font-size: 1.08rem; display: flex; align-items: center; gap: 8px; }
.card-body { padding: 16px; }
.search-box { position: relative; display: flex; align-items: center; }
.search-box i { position: absolute; left: 12px; color: #a89bb9; }
.search-box input { padding: 8px 12px 8px 36px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.9rem; width: 250px; }
.table-container { overflow-x: auto; max-width: 100%; }
.services-table { width: 100%; border-collapse: collapse; }
.services-table thead { background: rgba(138,43,226,0.15); }
.services-table th { padding: 14px; text-align: left; color: #f0e1ff; font-weight: 700; font-size: 0.9rem; border-bottom: 2px solid rgba(138,43,226,0.3); }
.services-table tbody tr { border-bottom: 1px solid rgba(189,147,255,0.15); transition: background .2s ease; }
.services-table tbody tr:hover { background: rgba(189,147,255,0.08); }
.services-table td { padding: 14px; color: #ffffff; font-size: 0.9rem; }
.service-name { display: flex; align-items: center; gap: 8px; font-weight: 600; }
.price { color: #a0ff8f; font-weight: 600; }
.stock { padding: 4px 10px; border-radius: 6px; background: rgba(160,255,143,0.15); color: #a0ff8f; font-weight: 600; }
.stock.low { background: rgba(255,128,116,0.15); color: #ff8074; }
.badge { padding: 4px 12px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
.badge.active { background: rgba(160,255,143,0.15); color: #a0ff8f; }
.badge.inactive { background: rgba(255,128,116,0.15); color: #ff8074; }
.empty { color: #a89bb9; text-align: center; padding: 20px; }
.empty-state { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 12px 0; }
.empty-state i { font-size: 2.2rem; color: #bd93ff; }
.empty-title { font-weight: 700; color: #ffffff; }
.empty-sub { font-size: 0.9rem; color: #a89bb9; }

/* unificado: estado vacío grande a nivel de sección */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-body .empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-body .empty-sub { font-size: 1.05rem; color: #c7b8e6; }
.actions { display: flex; gap: 8px; }
.btn-icon { width: 32px; height: 32px; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .2s ease; }
.btn-icon.edit { background: rgba(138,43,226,0.2); color: #bd93ff; }
.btn-icon.edit:hover { background: rgba(138,43,226,0.35); transform: scale(1.1); }
.btn-icon.delete { background: rgba(255,128,116,0.15); color: #ff8074; }
.btn-icon.delete:hover { background: rgba(255,128,116,0.25); transform: scale(1.1); }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display: flex; align-items: center; justify-content: center; z-index: 1000; backdrop-filter: blur(4px); }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; width: 90%; max-width: 600px; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.5); }
.modal-small { max-width: 450px; }
.modal-header { padding: 20px; background: linear-gradient(135deg, rgba(189,147,255,0.15), rgba(138,43,226,0.15)); border-bottom: 1px solid rgba(138,43,226,0.3); display: flex; justify-content: space-between; align-items: center; }
.modal-header.danger { background: linear-gradient(135deg, rgba(255,128,116,0.15), rgba(255,80,60,0.15)); }
.modal-header h3 { margin: 0; color: #ffffff; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
.btn-close { background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 8px; transition: background .2s ease; }
.btn-close:hover { background: rgba(255,255,255,0.1); }
.modal-body { padding: 24px; max-height: calc(90vh - 140px); overflow-y: auto; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { color: #f0e1ff; font-size: 0.9rem; font-weight: 600; }
.form-group input, .form-group select, .form-group textarea { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.form-group select option { background-color: #140024; color: #ffffff; }
.checkbox-group { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
.checkbox-group input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; }
.modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
.btn-cancel { padding: 10px 20px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all .2s ease; }
.btn-cancel:hover { background: rgba(189,147,255,0.1); }
.btn-save { padding: 10px 20px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all .2s ease; }
.btn-save:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(138,43,226,0.35); }
.btn-delete { padding: 10px 20px; border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all .2s ease; }
.btn-delete:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,80,64,0.35); }
.warning-text { color: #ff8074; font-size: 0.9rem; margin-top: 8px; }
@media (max-width: 1100px) { .layout { grid-template-columns: 80px 1fr; } .kpis { grid-template-columns: repeat(2, 1fr); } .form-row { grid-template-columns: 1fr; } .page-header { flex-direction: column; gap: 16px; align-items: flex-start; } }
</style>
