<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <h1><i class="bi bi-people"></i> Clientes</h1>
        <button class="btn-add" @click="openModal()">
          <i class="bi bi-plus-circle"></i> Nuevo Cliente
        </button>
      </div>

      <section class="table-section">
        <div class="card" v-if="filteredClientes.length > 0">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Clientes</h3>
            <div class="search-box">
              <i class="bi bi-search"></i>
              <input type="text" v-model="searchQuery" placeholder="Buscar cliente..." />
            </div>
          </div>
          <div class="card-body">
            <div class="mobile-list">
              <div v-for="c in filteredClientes" :key="c.id" class="list-item">
                <div class="item-header">
                  <div class="item-title">
                    <i class="bi bi-person-circle"></i>
                    <div>
                      <div class="client-name">{{ c.nombre }} {{ c.apellido }}</div>
                      <div class="client-id" v-if="c.cedula">Cédula: {{ c.cedula }}</div>
                    </div>
                  </div>
                  <span class="badge" :class="c.is_active ? 'active' : 'inactive'">
                    {{ c.is_active ? 'Activo' : 'Inactivo' }}
                  </span>
                </div>
                <div class="item-info">
                  <div class="info-row">
                    <span class="label">Teléfono:</span>
                    <span class="value">{{ c.telefono || '—' }}</span>
                  </div>
                  <div class="info-row">
                    <span class="label">Email:</span>
                    <span class="value">{{ c.email || '—' }}</span>
                  </div>
                  <div class="info-row">
                    <span class="label">Dirección:</span>
                    <span class="value">{{ c.direccion || '—' }}</span>
                  </div>
                </div>
                <div class="item-actions">
                  <button class="btn-icon edit" @click="openModal(c)"><i class="bi bi-pencil"></i></button>
                  <button class="btn-icon delete" @click="confirmDelete(c)"><i class="bi bi-trash"></i></button>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-people"></i>
          <div class="empty-title">Sé el primero en agregar un cliente</div>
          <div class="empty-sub">Crea tu primer cliente para comenzar</div>
        </div>
      </section>

      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>
              <i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i>
              {{ editMode ? 'Editar Cliente' : 'Nuevo Cliente' }}
            </h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-row">
                <div class="form-group">
                  <label>Nombre *</label>
                  <input type="text" v-model="form.nombre" required />
                </div>
                <div class="form-group">
                  <label>Apellido *</label>
                  <input type="text" v-model="form.apellido" required />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Cédula *</label>
                  <input type="text" v-model="form.cedula" required />
                </div>
                <div class="form-group">
                  <label>Teléfono</label>
                  <input type="text" v-model="form.telefono" />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Email</label>
                  <input type="email" v-model="form.email" />
                </div>
                <div class="form-group">
                  <label>Dirección</label>
                  <input type="text" v-model="form.direccion" />
                </div>
              </div>
              <div class="form-group">
                <div class="checkbox-group">
                  <input type="checkbox" id="activo" v-model="form.is_active" />
                  <label for="activo">Cliente Activo</label>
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
            <p>¿Eliminar cliente <strong>{{ toDelete?.nombre }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete" @click="remove">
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
import { reactive, ref, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

const clientes = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)
const form = reactive({ id: null, nombre: '', apellido: '', cedula: '', telefono: '', email: '', direccion: '', is_active: true })

const filteredClientes = computed(() => {
  if (!searchQuery.value) return clientes.value
  const q = searchQuery.value.toLowerCase()
  return clientes.value.filter(c =>
    (c.nombre || '').toLowerCase().includes(q) ||
    (c.apellido || '').toLowerCase().includes(q) ||
    (c.cedula || '').toLowerCase().includes(q) ||
    (c.email || '').toLowerCase().includes(q) ||
    (c.telefono || '').toLowerCase().includes(q)
  )
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/clientes')
    const rows = data && data.success ? (data.data || []) : []
    clientes.value = rows.map(r => ({
      id: r.id,
      nombre: r.nombre,
      apellido: r.apellido,
      cedula: r.cedula,
      telefono: r.telefono,
      email: r.email,
      direccion: r.direccion,
      is_active: !!r.is_active,
    }))
  } catch {
    clientes.value = []
  }
}

const openModal = (c = null) => {
  if (c) {
    editMode.value = true
    Object.assign(form, { ...c })
  } else {
    editMode.value = false
    Object.assign(form, { id: null, nombre: '', apellido: '', cedula: '', telefono: '', email: '', direccion: '', is_active: true })
  }
  showModal.value = true
}

const closeModal = () => { showModal.value = false }

const save = async () => {
  try {
    if (editMode.value) {
      await apiClient.put('/clientes', {
        nombre: form.nombre,
        apellido: form.apellido,
        cedula: form.cedula,
        telefono: form.telefono,
        email: form.email,
        direccion: form.direccion,
        is_active: form.is_active ? 1 : 0,
      }, { params: { id: form.id } })
    } else {
      await apiClient.post('/clientes', {
        nombre: form.nombre,
        apellido: form.apellido,
        cedula: form.cedula,
        telefono: form.telefono,
        email: form.email,
        direccion: form.direccion,
        is_active: form.is_active ? 1 : 0,
      })
    }
    await load()
    closeModal()
  } catch {}
}

const confirmDelete = (c) => { toDelete.value = c; showDeleteModal.value = true }
const remove = async () => {
  try {
    await apiClient.delete('/clientes', { params: { id: toDelete.value.id } })
    await load()
  } catch {} finally {
    showDeleteModal.value = false
  }
}

onMounted(() => load())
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

.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border:none; padding:10px 16px; border-radius:10px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:6px; }

.table-section { margin-top: 8px; }
.card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 14px; overflow: hidden; box-shadow: 0 12px 30px rgba(138,43,226,0.15); }
.card-header { padding: 12px 14px; background: linear-gradient(135deg, rgba(189,147,255,0.10), rgba(138,43,226,0.10)); border-bottom: 1px solid rgba(138,43,226,0.3); display:flex; justify-content:space-between; align-items:center; gap:8px; }
.card-header h3 { margin: 0; color:#fff; font-size:0.95rem; display:flex; align-items:center; gap:6px; }
.card-body { padding: 14px; }

.search-box { position: relative; display:flex; align-items:center; }
.search-box i { position:absolute; left:10px; color:#a89bb9; }
.search-box input { width:100%; padding:8px 10px 8px 32px; border:1px solid rgba(189,147,255,0.25); background:rgba(255,255,255,0.05); color:#fff; border-radius:8px; font-size:0.9rem; }

.mobile-list { display:flex; flex-direction:column; gap:12px; }
.list-item { background: rgba(255,255,255,0.02); border: 1px solid rgba(189,147,255,0.25); border-radius: 12px; padding: 12px; }
.item-header { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:8px; }
.item-title { display:flex; align-items:flex-start; gap:8px; color:#fff; }
.item-title i { color:#bd93ff; margin-top:2px; }
.client-name { font-weight:600; }
.client-id { font-size:0.8rem; color:#a89bb9; }

.badge { padding:4px 10px; border-radius:10px; font-size:0.75rem; font-weight:600; }
.badge.active { background: rgba(160,255,143,0.15); color:#a0ff8f; }
.badge.inactive { background: rgba(255,128,116,0.15); color:#ff8074; }

.item-info { display:flex; flex-direction:column; gap:6px; margin-bottom:10px; }
.info-row { display:flex; justify-content:space-between; font-size:0.85rem; }
.label { color:#a89bb9; }
.value { color:#fff; }

.item-actions { display:flex; gap:8px; justify-content:flex-end; }
.btn-icon { width:36px; height:36px; border:none; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center; }
.btn-icon.edit { background: rgba(138,43,226,0.2); color:#bd93ff; }
.btn-icon.delete { background: rgba(255,128,116,0.15); color:#ff8074; }

.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display:flex; align-items:center; justify-content:center; z-index:1000; padding:16px; }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; width: 100%; max-width: 500px; max-height: 90vh; overflow: hidden; }
.modal-small { max-width: 420px; }
.modal-header { padding:16px; border-bottom:1px solid rgba(138,43,226,0.3); display:flex; justify-content:space-between; align-items:center; }
.btn-close { background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer; }
.modal-body { padding:16px; max-height:calc(90vh - 120px); overflow-y:auto; }

.form-row { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
.form-group { margin-bottom:12px; display:flex; flex-direction:column; gap:6px; }
.form-group label { color:#f0e1ff; font-size:0.9rem; font-weight:600; }
.form-group input { padding:10px 12px; border:1px solid rgba(189,147,255,0.25); background:rgba(255,255,255,0.05); border-radius:8px; color:#fff; font-size:0.9rem; box-sizing:border-box; }

.modal-actions { display:flex; gap:10px; margin-top:16px; }
.btn-cancel, .btn-save, .btn-delete { flex:1; padding:10px; border-radius:8px; font-weight:600; cursor:pointer; }
.btn-cancel { border:1px solid rgba(189,147,255,0.35); background:transparent; color:#fff; }
.btn-save { border:none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; }
.btn-delete { border:none; background: linear-gradient(135deg, #ff5040, #ff8074); color:#fff; }

.warning-text { color:#ff8074; font-size:0.85rem; margin-top:8px; }
</style>
