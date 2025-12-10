<template>
  <div class="mobile-layout">
    <main class="mobile-page">
      <div class="page-header">
        <div class="page-header-main">
          <h1><i class="bi bi-truck"></i> Proveedores</h1>
          <button class="btn-add-header" @click="openModal()">
            <i class="bi bi-plus"></i>
          </button>
        </div>
        <div class="search-box" v-if="proveedores.length > 0">
          <i class="bi bi-search"></i>
          <input type="text" v-model="searchQuery" placeholder="Buscar proveedor..." />
        </div>
      </div>

      <section class="providers-list">
        <div v-if="filtered.length === 0" class="empty-body">
          <i class="bi bi-truck"></i>
          <div class="empty-title">Sé el primero en agregar un proveedor</div>
          <div class="empty-sub">Crea tu primer proveedor para comenzar</div>
        </div>
        <div v-else v-for="p in filtered" :key="p.id" class="provider-card">
          <div class="provider-header">
            <div class="provider-info">
              <h3>{{ p.nombre }}</h3>
              <span class="contact">{{ p.contacto || '—' }}</span>
            </div>
            <span class="badge" :class="p.activo ? 'active' : 'inactive'">
              {{ p.activo ? 'Activo' : 'Inactivo' }}
            </span>
          </div>
          <div class="provider-body">
            <div class="info-row"><span class="label">Teléfono:</span><span>{{ p.telefono || '—' }}</span></div>
            <div class="info-row"><span class="label">Email:</span><span>{{ p.email || '—' }}</span></div>
          </div>
          <div class="provider-actions">
            <button class="btn-edit" @click="openModal(p)"><i class="bi bi-pencil"></i> Editar</button>
            <button class="btn-delete" @click="confirmDelete(p)"><i class="bi bi-trash"></i> Eliminar</button>
          </div>
        </div>
      </section>
      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editMode ? 'Editar Proveedor' : 'Nuevo Proveedor' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-group">
                <label>Nombre *</label>
                <input type="text" v-model="form.nombre" required />
              </div>
              <div class="form-group">
                <label>Contacto</label>
                <input type="text" v-model="form.contacto" />
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Teléfono</label>
                  <input type="text" v-model="form.telefono" />
                </div>
                <div class="form-group">
                  <label>Email</label>
                  <input type="email" v-model="form.email" />
                </div>
              </div>
              <div class="form-group">
                <div class="checkbox-group">
                  <input type="checkbox" id="activo" v-model="form.activo" />
                  <label for="activo">Proveedor Activo</label>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save">{{ editMode ? 'Actualizar' : 'Guardar' }}</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger"><h3>Confirmar Eliminación</h3></div>
          <div class="modal-body">
            <p>¿Eliminar <strong>{{ toDelete?.nombre }}</strong>?</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete-confirm" @click="remove">Eliminar</button>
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

const proveedores = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)
const form = reactive({ id: null, nombre: '', contacto: '', telefono: '', email: '', activo: true })

const filtered = computed(() => {
  if (!searchQuery.value) return proveedores.value
  const q = searchQuery.value.toLowerCase()
  return proveedores.value.filter(p => (p.nombre||'').toLowerCase().includes(q) || (p.contacto||'').toLowerCase().includes(q))
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/providers')
    const rows = data && data.success ? (data.data || []) : []
    proveedores.value = rows.map(r => ({
      id: r.id,
      nombre: r.name,
      contacto: r.contact_name,
      telefono: r.phone,
      email: r.email,
      activo: !!r.is_active,
    }))
  } catch { proveedores.value = [] }
}

const openModal = (p = null) => { editMode.value = !!p; Object.assign(form, p ? { ...p } : { id: null, nombre: '', contacto: '', telefono: '', email: '', activo: true }); showModal.value = true }
const closeModal = () => { showModal.value = false }
const save = async () => {
  try {
    if (editMode.value) {
      await apiClient.put('/providers', {
        name: form.nombre,
        contact_name: form.contacto,
        phone: form.telefono,
        email: form.email,
        is_active: form.activo ? 1 : 0,
      }, { params: { id: form.id } })
    } else {
      await apiClient.post('/providers', {
        name: form.nombre,
        contact_name: form.contacto,
        phone: form.telefono,
        email: form.email,
        is_active: form.activo ? 1 : 0,
      })
    }
    await load(); closeModal()
  } catch {}
}
const confirmDelete = (p) => { toDelete.value = p; showDeleteModal.value = true }
const remove = async () => {
  try { await apiClient.delete('/providers', { params: { id: toDelete.value.id } }); await load() } catch {} finally { showDeleteModal.value = false }
}

onMounted(load)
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
.providers-list { display: flex; flex-direction: column; gap: 12px; }
.provider-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 14px; padding: 14px; }
.provider-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
.provider-info h3 { margin: 0 0 2px 0; color: #ffffff; font-size: 1rem; }
.contact { color: #a89bb9; font-size: 0.85rem; }
.badge { padding: 4px 10px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; }
.badge.active { background: rgba(160,255,143,0.15); color: #a0ff8f; }
.badge.inactive { background: rgba(255,128,116,0.15); color: #ff8074; }
.provider-body { margin-bottom: 10px; }
.info-row { display: flex; justify-content: space-between; color: #ffffff; font-size: 0.9rem; }
.provider-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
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
.modal-body { padding:16px; max-height:calc(90vh - 120px); overflow-y:auto; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; color: #f0e1ff; font-size: 0.9rem; font-weight: 600; margin-bottom: 6px; }
.form-group input { width: 100%; padding: 12px; border: 1px solid rgba(189,147,255,0.25); background: rgba(255,255,255,0.05); border-radius: 8px; color: #ffffff; font-size: 0.95rem; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.checkbox-group { display: flex; align-items: center; gap: 8px; }
.checkbox-group input[type="checkbox"] { width: 20px; height: 20px; }
.modal-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
.btn-cancel { padding: 12px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; font-weight: 600; }
.btn-save { padding: 12px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; font-weight: 600; }
.btn-delete-confirm { padding: 12px; border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; border-radius: 8px; font-weight: 600; }
.empty { text-align: center; padding: 40px 20px; color: #a89bb9; }
.empty i { font-size: 3rem; margin-bottom: 12px; display: block; }

/* estado vacío grande */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 48px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.2rem; }
.empty-sub { font-size: 0.95rem; color: #c7b8e6; }
</style>
