<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-truck"></i> Proveedores</h1>
        <div class="header-actions">
          <div class="search-box" v-if="proveedores.length > 0">
            <i class="bi bi-search"></i>
            <input type="text" v-model="searchQuery" placeholder="Buscar proveedor..." />
          </div>
          <button class="btn-add" @click="openModal()">
            <i class="bi bi-plus-circle"></i> Nuevo Proveedor
          </button>
        </div>
      </div>

      <section class="table-section">
        <div v-if="filtered.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Proveedores</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>Logo</th>
                    <th>Nombre</th>
                    <th>Contacto</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="p in filtered" :key="p.id">
                    <td>
                      <div class="provider-logo-wrapper">
                        <img
                          v-if="p.logoPreview"
                          :src="p.logoPreview"
                          alt="Logo proveedor"
                          class="provider-logo-thumb"
                        />
                        <div v-else class="provider-logo-placeholder">
                          <i class="bi bi-image"></i>
                        </div>
                      </div>
                    </td>
                    <td class="provider-name">
                      <i class="bi bi-building"></i>
                      {{ p.nombre }}
                    </td>
                    <td>{{ p.contacto || '—' }}</td>
                    <td>{{ p.telefono || '—' }}</td>
                    <td>{{ p.email || '—' }}</td>
                    <td>{{ p.descripcion || '—' }}</td>
                    <td>
                      <span class="badge" :class="p.activo ? 'active' : 'inactive'">{{ p.activo ? 'Activo' : 'Inactivo' }}</span>
                    </td>
                    <td class="actions">
                      <button class="btn-icon edit" @click="openModal(p)"><i class="bi bi-pencil"></i></button>
                      <button class="btn-icon delete" @click="confirmDelete(p)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div v-else class="empty-body">
          <i class="bi bi-truck"></i>
          <div class="empty-title">Sé el primero en agregar un proveedor</div>
          <div class="empty-sub">Crea tu primer proveedor para comenzar</div>
        </div>
      </section>

      <!-- Modal Crear/Editar -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3><i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i> {{ editMode ? 'Editar Proveedor' : 'Nuevo Proveedor' }}</h3>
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
                  <label>Contacto</label>
                  <input type="text" v-model="form.contacto" />
                </div>
              </div>
              <div class="form-row form-row-full">
                <div class="form-group">
                  <label>Descripción</label>
                  <textarea v-model="form.descripcion" rows="3"></textarea>
                </div>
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
              <div class="form-row">
                <div class="form-group">
                  <label>Logo / Imagen</label>
                  <div class="logo-input-modes">
                    <button
                      type="button"
                      class="logo-mode-btn"
                      :class="logoMode === 'file' ? 'active' : ''"
                      @click="logoMode = 'file'"
                    >
                      Desde tu equipo
                    </button>
                    <button
                      type="button"
                      class="logo-mode-btn"
                      :class="logoMode === 'url' ? 'active' : ''"
                      @click="logoMode = 'url'"
                    >
                      Enlace URL
                    </button>
                  </div>

                  <div v-if="logoMode === 'file'" class="logo-file-wrapper">
                    <input  type="file" accept="image/*" @change="onLogoFileChange" />
                    <small class="helper-text">Se sube y se guarda de forma segura en el servidor.</small>
                  </div>

                  <div v-else class="logo-url-wrapper">
                    <input type="url" v-model="form.logo_url" placeholder="https://..." />
                    <small class="helper-text">Usa una URL directa de imagen (CDN, hosting propio, etc.).</small>
                  </div>
                </div>
                <div class="form-group">
                  <label>Vista previa</label>
                  <div class="provider-logo-preview-box">
                    <img
                      v-if="logoPreview"
                      :src="logoPreview"
                      alt="Vista previa logo"
                      class="provider-logo-thumb large"
                    />
                    <div v-else class="provider-logo-placeholder large">
                      <i class="bi bi-image"></i>
                    </div>
                  </div>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <div class="checkbox-group">
                    <input type="checkbox" id="activo" v-model="form.activo" />
                    <label for="activo">Proveedor Activo</label>
                  </div>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeModal">Cancelar</button>
                <button type="submit" class="btn-save"><i class="bi bi-check-circle"></i> {{ editMode ? 'Actualizar' : 'Guardar' }}</button>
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
            <p>¿Eliminar <strong>{{ toDelete?.nombre }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button class="btn-cancel" @click="showDeleteModal = false">Cancelar</button>
              <button class="btn-delete" @click="remove"><i class="bi bi-trash"></i> Eliminar</button>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref, computed, defineAsyncComponent, onMounted } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import apiClient from '@/apiClient'

const MobileProveedores = defineAsyncComponent(() => import('./mobile/Proveedores.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileProveedores : null)
window.addEventListener('resize', () => { isMobile.value = window.innerWidth <= 992 })

const proveedores = ref([])
const searchQuery = ref('')
const logoMode = ref('file')
const logoPreview = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)
const form = reactive({ id: null, nombre: '', contacto: '', telefono: '', email: '', descripcion: '', logo_url: '', logo_base64: '', activo: true })

const filtered = computed(() => {
  if (!searchQuery.value) return proveedores.value
  return proveedores.value.filter(p =>
    (p.nombre||'').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    (p.contacto||'').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    (p.email||'').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
    (p.descripcion||'').toLowerCase().includes(searchQuery.value.toLowerCase())
  )
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/providers')
    const rows = data && data.success ? (data.data || []) : []
    proveedores.value = rows.map(r => {
      const logoUrl = r.logo_url || ''
      const logoB64 = r.logo_base64 || ''
      let preview = ''
      if (logoUrl) {
        preview = logoUrl
      } else if (logoB64) {
        const isDataUrl = logoB64.startsWith('data:')
        preview = isDataUrl ? logoB64 : `data:image/png;base64,${logoB64}`
      }

      return {
        id: r.id,
        nombre: r.name,
        contacto: r.contact_name,
        telefono: r.phone,
        email: r.email,
        descripcion: r.description,
        logo_url: logoUrl,
        logo_base64: logoB64,
        logoPreview: preview,
        activo: !!r.is_active,
      }
    })
  } catch {
    proveedores.value = []
  }
}

const openModal = (p = null) => {
  if (p) {
    editMode.value = true
    Object.assign(form, {
      id: p.id,
      nombre: p.nombre,
      contacto: p.contacto,
      telefono: p.telefono,
      email: p.email,
      descripcion: p.descripcion || '',
      logo_url: p.logo_url || '',
      logo_base64: p.logo_base64 || '',
      activo: p.activo,
    })
    logoPreview.value = p.logoPreview || ''
  } else {
    editMode.value = false
    Object.assign(form, { id: null, nombre: '', contacto: '', telefono: '', email: '', descripcion: '', logo_url: '', logo_base64: '', activo: true })
    logoPreview.value = ''
  }
  showModal.value = true
}
const closeModal = () => { showModal.value = false }

const onLogoFileChange = async (event) => {
  const file = event.target.files && event.target.files[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    const result = reader.result || ''
    logoPreview.value = String(result)

    if (typeof result === 'string') {
      if (result.startsWith('data:')) {
        form.logo_base64 = result
      } else {
        const commaIndex = result.indexOf(',')
        form.logo_base64 = commaIndex !== -1 ? result.slice(commaIndex + 1) : result
      }
      form.logo_url = ''
    }
  }
  reader.readAsDataURL(file)
}

const save = async () => {
  try {
    if (editMode.value) {
      await apiClient.put('/providers', {
        name: form.nombre,
        contact_name: form.contacto,
        phone: form.telefono,
        email: form.email,
        description: form.descripcion,
        logo_url: form.logo_url,
        logo_base64: form.logo_base64,
        is_active: form.activo ? 1 : 0,
      }, { params: { id: form.id } })
    } else {
      await apiClient.post('/providers', {
        name: form.nombre,
        contact_name: form.contacto,
        phone: form.telefono,
        email: form.email,
        description: form.descripcion,
        logo_url: form.logo_url,
        logo_base64: form.logo_base64,
        is_active: form.activo ? 1 : 0,
      })
    }
    await load()
    closeModal()
  } catch {}
}

const confirmDelete = (p) => { toDelete.value = p; showDeleteModal.value = true }
const remove = async () => {
  try {
    await apiClient.delete('/providers', { params: { id: toDelete.value.id } })
    await load()
  } catch {} finally {
    showDeleteModal.value = false
  }
}

onMounted(() => load())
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

.provider-logo-wrapper { display: flex; align-items: center; justify-content: center; }
.provider-logo-thumb { width: 36px; height: 36px; border-radius: 10px; object-fit: cover; box-shadow: 0 0 8px rgba(0,0,0,0.35); border: 1px solid rgba(189,147,255,0.4); }
.provider-logo-thumb.large { width: 72px; height: 72px; }
.provider-logo-placeholder { width: 36px; height: 36px; border-radius: 10px; background: rgba(189,147,255,0.08); display:flex; align-items:center; justify-content:center; color:#a89bb9; border:1px dashed rgba(189,147,255,0.4); }
.provider-logo-placeholder.large { width: 72px; height: 72px; }
.provider-logo-preview-box { display:flex; align-items:center; justify-content:flex-start; min-height: 72px; padding: 10px 12px; background: rgba(10,0,20,0.9); border-radius: 10px; border: 1px solid rgba(189,147,255,0.25); }

.logo-input-modes { display:flex; gap:8px; margin-bottom:8px; background: rgba(10,0,25,0.9); padding: 6px; border-radius: 10px; border: 1px solid rgba(189,147,255,0.25); }
.logo-mode-btn { padding:6px 10px; border-radius:8px; border:1px solid rgba(189,147,255,0.4); background:rgba(10,0,20,0.9); color:#ffffff; font-size:0.8rem; cursor:pointer; }
.logo-mode-btn.active { background:linear-gradient(135deg, #4B0082, #6B1FA8); border-color:transparent; box-shadow:0 0 10px rgba(138,43,226,0.45); }
.logo-file-wrapper, .logo-url-wrapper { margin-top: 6px; padding: 8px 10px; background: rgba(10,0,25,0.85); border-radius: 10px; border: 1px solid rgba(189,147,255,0.25); }
.logo-file-wrapper input[type="file"] {
  width: 100%;
  padding: 8px 12px;
  border-radius: 8px;
  border: 1px solid rgba(189,147,255,0.45);
  background: linear-gradient(135deg, rgba(20,0,35,0.95), rgba(40,0,70,0.95));
  color: #ffffff;
  font-size: 0.85rem;
  cursor: pointer;
}
.logo-file-wrapper input[type="file"]:hover {
  border-color: rgba(189,147,255,0.8);
}
.logo-file-wrapper input[type="file"]::file-selector-button {
  margin-right: 10px;
  padding: 6px 12px;
  border-radius: 6px;
  border: 1px solid rgba(189,147,255,0.6);
  background: linear-gradient(135deg, #4B0082, #6B1FA8);
  color: #ffffff;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}
.logo-file-wrapper input[type="file"]::file-selector-button:hover {
  border-color: rgba(220,200,255,0.9);
}
.logo-url-wrapper input[type="url"] { width: 100%; }
.helper-text { display:block; margin-top:4px; font-size:0.75rem; color:#a89bb9; }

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
.form-group input, .form-group select, .form-group textarea { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; resize: vertical; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-group textarea:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-row-full { grid-template-columns: 1fr; }
.form-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.form-group select option { background-color: #140024; color: #ffffff; }
.checkbox-group { display: flex; align-items: center; gap: 8px; margin-top: 8px; }

.badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
}

.badge.active {
  background-color: rgba(76, 175, 80, 0.18);
  color: #7CFC98;
  border: 1px solid rgba(76, 175, 80, 0.5);
}

.badge.inactive {
  background-color: rgba(244, 67, 54, 0.18);
  color: #FF8A80;
  border: 1px solid rgba(244, 67, 54, 0.55);
}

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
</style>
