<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1><i class="bi bi-people"></i> Gestión de Usuarios</h1>
        <div class="header-actions">
          <button class="btn-add" @click="openAddModal"><i class="bi bi-person-plus"></i> Nuevo Usuario</button>
        </div>
      </div>

      <!-- Estado vacío global -->
      <div v-if="noUsers" class="empty-body">
        <i class="bi bi-people"></i>
        <div class="empty-title">Sé el primero en empezar</div>
        <div class="empty-sub">Aún no hay usuarios</div>
      </div>

      <!-- Tabs -->
      <div class="tabs" v-if="!noUsers">
        <button 
          class="tab" 
          :class="{ active: activeTab === 'usuarios' }"
          @click="activeTab = 'usuarios'"
        >
          <i class="bi bi-people-fill"></i> Usuarios
        </button>
        <button 
          class="tab" 
          :class="{ active: activeTab === 'actividad' }"
          @click="activeTab = 'actividad'"
        >
          <i class="bi bi-activity"></i> Actividad en Vivo
        </button>
        <button 
          class="tab" 
          :class="{ active: activeTab === 'permisos' }"
          @click="activeTab = 'permisos'"
        >
          <i class="bi bi-shield-lock"></i> Permisos por Rol
        </button>
      </div>

      <!-- Tab: Usuarios -->
      <section v-if="!noUsers && activeTab === 'usuarios'" class="content-section">
        <div class="users-grid">
          <div v-for="user in usuarios" :key="user.id" class="user-card">
            <div class="user-avatar">
              <i class="bi bi-person-circle"></i>
            </div>
            <div class="user-info">
              <h3>{{ user.nombre }} {{ user.apellido }}</h3>
              <p class="user-email"><i class="bi bi-envelope"></i> {{ user.email }}</p>
              <p class="user-username"><i class="bi bi-at"></i> {{ user.nombre_usuario }}</p>
              <div class="user-meta">
                <span class="badge" :class="getRoleBadgeClass(user.role)">{{ user.role }}</span>
                <span class="status" :class="{ active: user.is_active }">
                  <i class="bi" :class="user.is_active ? 'bi-circle-fill' : 'bi-circle'"></i>
                  {{ user.is_active ? 'Activo' : 'Inactivo' }}
                </span>
              </div>
            </div>
            <div class="user-actions">
              <button class="btn-icon" @click="editUser(user)" title="Editar usuario">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn-icon" @click="toggleUserStatus(user)" :title="user.is_active ? 'Desactivar' : 'Activar'">
                <i class="bi" :class="user.is_active ? 'bi-person-slash' : 'bi-person-check'"></i>
              </button>
              <button class="btn-icon" @click="confirmDeleteUser(user)" title="Eliminar usuario">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Modal Crear/Editar Usuario -->
      <div v-if="showAddUser" class="modal-overlay" @click.self="closeAddModal">
        <div class="modal">
          <div class="modal-header">
            <h3>
              <i :class="editMode ? 'bi bi-pencil-square' : 'bi bi-person-plus'"></i>
              {{ editMode ? 'Editar Usuario' : 'Nuevo Usuario' }}
            </h3>
            <button class="btn-close" @click="closeAddModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="saveUser">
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
                  <label>Email *</label>
                  <input type="email" v-model="form.email" required />
                </div>
                <div class="form-group">
                  <label>Usuario *</label>
                  <input type="text" v-model="form.nombre_usuario" required />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Contraseña *</label>
                  <input type="password" v-model="form.password" :required="!editMode" />
                </div>
                <div class="form-group">
                  <label>Rol *</label>
                  <select v-model.number="form.role_id" required>
                    <option :value="r.id" v-for="r in roles" :key="r.id">{{ r.name }}</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Empresa (nombre, opcional)</label>
                  <input type="text" v-model="form.nombre_empresa" placeholder="Nombre de la empresa" />
                </div>
                <div class="form-group">
                  <label>Activo</label>
                  <div class="checkbox-inline">
                    <input id="chk-user-active" type="checkbox" v-model="form.is_active" />
                    <label for="chk-user-active">Usuario activo</label>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label>Dirección</label>
                  <input type="text" v-model="form.direccion" placeholder="Dirección del usuario" />
                </div>
                <div class="form-group">
                  <label>Teléfono</label>
                  <input type="text" v-model="form.telefono" placeholder="Teléfono principal" />
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label>Teléfono secundario</label>
                  <input type="text" v-model="form.telefono_secundario" placeholder="Otro teléfono de contacto" />
                </div>
                <div class="form-group">
                  <label>Descripción del usuario</label>
                  <textarea v-model="form.descripcion_usuario" rows="2" placeholder="Notas o rol del usuario en la empresa"></textarea>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label>Descripción de la empresa</label>
                  <textarea v-model="form.descripcion_empresa" rows="2" placeholder="Notas sobre la empresa asociada"></textarea>
                </div>
              </div>
              <div class="modal-actions">
                <button type="button" class="btn-cancel" @click="closeAddModal">Cancelar</button>
                <button type="submit" class="btn-save">
                  <i class="bi bi-check-circle"></i>
                  {{ editMode ? 'Actualizar' : 'Guardar' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal Eliminar Usuario -->
      <div v-if="showDeleteUser" class="modal-overlay" @click.self="showDeleteUser = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3><i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar al usuario <strong>{{ userToDelete?.nombre }} {{ userToDelete?.apellido }}</strong>?</p>
            <p class="warning-text">Esta acción no se puede deshacer.</p>
            <div class="modal-actions">
              <button type="button" class="btn-cancel" @click="showDeleteUser = false">Cancelar</button>
              <button type="button" class="btn-delete" @click="deleteUser">
                <i class="bi bi-trash"></i> Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: Actividad en Vivo -->
      <section v-if="!noUsers && activeTab === 'actividad'" class="content-section">
        <div class="activity-header">
          <h2><i class="bi bi-broadcast"></i> Usuarios Conectados</h2>
          <span class="online-count">{{ usuariosOnline.length }} en línea</span>
        </div>
        <div class="activity-grid">
          <div v-for="activity in usuariosOnline" :key="activity.userId" class="activity-card">
            <div class="activity-user">
              <div class="user-avatar-sm">
                <i class="bi bi-person-circle"></i>
              </div>
              <div>
                <h4>{{ activity.nombre }}</h4>
                <span class="role-badge" :class="getRoleBadgeClass(activity.role)">{{ activity.role }}</span>
              </div>
            </div>
            <div class="activity-details">
              <div class="activity-item">
                <i class="bi bi-window"></i>
                <span>Pestaña: <strong>{{ activity.currentTab }}</strong></span>
              </div>
              <div class="activity-item">
                <i class="bi bi-clock"></i>
                <span>Última actividad: {{ activity.lastActivity }}</span>
              </div>
              <div class="activity-item">
                <i class="bi bi-geo-alt"></i>
                <span>IP: {{ activity.ip }}</span>
              </div>
            </div>
            <div class="pulse-indicator"></div>
          </div>
        </div>
      </section>

      <!-- Tab: Permisos por Rol -->
      <section v-if="!noUsers && activeTab === 'permisos'" class="content-section">
        <div class="permissions-grid">
          <div v-for="role in roles" :key="role.id" class="permission-card" :class="{ 'span-2': role.id === 3 }">
            <div class="permission-header">
              <h3><i class="bi bi-shield-check"></i> {{ role.name }}</h3>
              <span class="users-count">{{ getUserCountByRole(role.name) }} usuarios</span>
            </div>
            <div class="permissions-list">
              <div v-for="perm in permisos" :key="perm.id" class="permission-item">
                <label class="checkbox-label">
                  <input 
                    type="checkbox" 
                    :checked="hasPermission(role.id, perm.id)"
                    @change="togglePermission(role.id, perm.id)"
                  />
                  <span class="checkbox-custom"></span>
                  <div class="permission-info">
                    <i class="bi" :class="perm.icon"></i>
                    <div>
                      <strong>{{ perm.name }}</strong>
                      <p>{{ perm.description }}</p>
                    </div>
                  </div>
                </label>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
  <transition name="toast-fade">
    <div
      v-if="toast.visible"
      class="users-toast"
      :class="toast.type"
      role="status"
      aria-live="polite"
      @click="toast.visible = false"
    >
      <i v-if="toast.type === 'success'" class="bi bi-check-circle"></i>
      <i v-else-if="toast.type === 'error'" class="bi bi-exclamation-triangle"></i>
      <span>{{ toast.text }}</span>
    </div>
  </transition>
</template>

<script setup>
import { ref, reactive, onMounted, onBeforeUnmount, computed, defineAsyncComponent } from 'vue'
import Sidebar from '@/components/Sidebar.vue'
import apiClient from '@/apiClient'

const MobileUsuarios = defineAsyncComponent(() => import('./mobile/Usuarios.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobileUsuarios : null)
const handleResize = () => { isMobile.value = window.innerWidth <= 992 }

const activeTab = ref('usuarios')
const showAddUser = ref(false)
const editMode = ref(false)
const editingId = ref(null)
const showDeleteUser = ref(false)
const userToDelete = ref(null)
const form = reactive({
  nombre: '',
  apellido: '',
  email: '',
  nombre_usuario: '',
  password: '',
  role_id: null,
  empresa_id: null,
  nombre_empresa: '',
  direccion: '',
  telefono: '',
  telefono_secundario: '',
  descripcion_usuario: '',
  descripcion_empresa: '',
  is_active: true,
})

const toast = reactive({ visible: false, text: '', type: 'info', timer: null })

const usuarios = ref([])
const nonDemoUsers = computed(() => usuarios.value.filter(u => (u.email || '').toLowerCase() !== 'demo@onoxfri.local' && (u.nombre_usuario || '').toLowerCase() !== 'demo'))
const noUsers = computed(() => nonDemoUsers.value.length === 0)

const currentUser = ref(null)
const usuariosOnline = computed(() => {
  if (!currentUser.value) return []
  const u = usuarios.value.find(x => x.id === currentUser.value.id || x.email === currentUser.value.email)
  if (!u) return []
  return [{
    userId: u.id,
    nombre: `${u.nombre || ''} ${u.apellido || ''}`.trim() || (u.email || ''),
    role: roles.value.find(r => r.id === u.role_id)?.name || 'Usuario',
    currentTab: activeTab.value.charAt(0).toUpperCase() + activeTab.value.slice(1),
    lastActivity: 'En línea',
    ip: '-'
  }]
})

const roles = ref([
  { id: 1, name: 'Superusuario' },
  { id: 2, name: 'Gerente' },
  { id: 3, name: 'Asistente' }
])

const permisos = ref([
  { id: 1, name: 'Ver Dashboard', description: 'Acceso a la página principal', icon: 'bi-speedometer2' },
  { id: 2, name: 'Gestionar Inventario', description: 'Crear, editar y eliminar productos', icon: 'bi-box-seam' },
  { id: 3, name: 'Ver Pedidos', description: 'Visualizar lista de pedidos', icon: 'bi-cart' },
  { id: 4, name: 'Gestionar Pedidos', description: 'Crear y modificar pedidos', icon: 'bi-cart-plus' },
  { id: 5, name: 'Ver Reportes', description: 'Acceso a reportes y análisis', icon: 'bi-graph-up' },
  { id: 6, name: 'Exportar Datos', description: 'Descargar reportes en PDF/Excel', icon: 'bi-download' },
  { id: 7, name: 'Gestionar Usuarios', description: 'Crear, editar y eliminar usuarios', icon: 'bi-people' },
  { id: 8, name: 'Configurar Sistema', description: 'Acceso a configuración avanzada', icon: 'bi-gear' }
])

const rolePermissions = ref({
  1: [1, 2, 3, 4, 5, 6, 7, 8], // Superusuario: todos los permisos
  2: [1, 2, 3, 4, 5, 6], // Gerente: sin usuarios ni configuración
  3: [1, 3, 5] // Asistente: solo ver
})

const getRoleBadgeClass = (role) => {
  const classes = {
    'Superusuario': 'badge-super',
    'Gerente': 'badge-gerente',
    'Asistente': 'badge-asistente'
  }
  return classes[role] || ''
}

const getUserCountByRole = (roleName) => {
  return usuarios.value.filter(u => u.role === roleName).length
}

const hasPermission = (roleId, permId) => {
  return rolePermissions.value[roleId]?.includes(permId) || false
}

const togglePermission = (roleId, permId) => {
  if (!rolePermissions.value[roleId]) {
    rolePermissions.value[roleId] = []
  }
  
  const index = rolePermissions.value[roleId].indexOf(permId)
  if (index > -1) {
    rolePermissions.value[roleId].splice(index, 1)
  } else {
    rolePermissions.value[roleId].push(permId)
  }
  
  console.log('Permisos actualizados:', rolePermissions.value)
}

const editUser = (user) => {
  if (!user) return
  editMode.value = true
  editingId.value = user.id
  Object.assign(form, {
    nombre_empresa: user.nombre_empresa || '',
    nombre: user.nombre || '',
    apellido: user.apellido || '',
    email: user.email || '',
    nombre_usuario: user.nombre_usuario || '',
    // Valor ficticio para indicar que ya tiene contraseña
    password: '********',
    role_id: user.role_id || roles.value[0]?.id || null,
    empresa_id: user.empresa_id || null,
    direccion: user.direccion || '',
    telefono: user.telefono || '',
    telefono_secundario: user.telefono_secundario || '',
    descripcion_usuario: user.descripcion_usuario || '',
    descripcion_empresa: user.descripcion_empresa || '',
    is_active: user.is_active ?? true,
  })
  showAddUser.value = true
}

const toggleUserStatus = (user) => {
  if (!user || !user.id) return
  const newStatus = user.is_active ? 0 : 1
  apiClient.put('/users', {
    email: user.email,
    nombre_empresa: user.nombre_empresa || '',
    nombre: user.nombre,
    apellido: user.apellido,
    nombre_usuario: user.nombre_usuario,
    direccion: user.direccion || '',
    telefono: user.telefono || '',
    telefono_secundario: user.telefono_secundario || '',
    role_id: user.role_id,
    is_active: newStatus,
    empresa_id: user.empresa_id ?? null,
  }, { params: { id: user.id } })
    .then(() => {
      user.is_active = !!newStatus
      showToast('Estado de usuario actualizado', 'success')
    })
    .catch((e) => {
      console.error(e)
      showToast('No se pudo actualizar el estado', 'error')
    })
}

const openAddModal = () => {
  editMode.value = false
  editingId.value = null
  Object.assign(form, {
    nombre: '',
    apellido: '',
    email: '',
    nombre_usuario: '',
    password: '',
    role_id: roles.value[0]?.id || null,
    empresa_id: null,
    nombre_empresa: '',
    direccion: '',
    telefono: '',
    telefono_secundario: '',
    descripcion_usuario: '',
    descripcion_empresa: '',
    is_active: true,
  })
  showAddUser.value = true
}
const closeAddModal = () => { showAddUser.value = false }

const loadUsers = async () => {
  try {
    const response = await apiClient.get('/users')
    const payload = response?.data
    if (payload?.success && Array.isArray(payload.data)) {
      usuarios.value = payload.data.map(u => ({
        ...u,
        role: roles.value.find(r => r.id === u.role_id)?.name || `Rol ${u.role_id}`
      }))
    } else {
      usuarios.value = []
    }
  } catch (e) {
    console.error(e)
    usuarios.value = []
  }
}

const saveUser = async () => {
  try {
    const payload = { ...form }

    // Si estamos editando y la contraseña no se cambió (sigue con el valor ficticio), no enviar password
    if (editMode.value && (payload.password === '********' || !payload.password)) {
      delete payload.password
    }
    let data
    if (editMode.value && editingId.value) {
      const resp = await apiClient.put('/users', payload, { params: { id: editingId.value } })
      data = resp?.data
    } else {
      const resp = await apiClient.post('/users', payload)
      data = resp?.data
    }

    if (data?.success) {
      await loadUsers()
      if (!editMode.value) {
        // Si se ingresó nombre de empresa, activar visibilidad en navegación
        if (form.nombre_empresa && form.nombre_empresa.trim().length > 0) {
          try {
            localStorage.setItem('empresa_visible', '1')
            localStorage.setItem('empresa_nombre', form.nombre_empresa.trim())
            window.dispatchEvent(new Event('storage'))
          } catch {}
        }
        showToast('Usuario creado correctamente', 'success')
      } else {
        showToast('Usuario actualizado correctamente', 'success')
      }
      closeAddModal()
    }
  } catch (e) {
    console.error(e)
    const message = e?.response?.data?.message || e.message || 'No se pudo crear el usuario'
    showToast(message, 'error')
  }
}

const confirmDeleteUser = (user) => {
  userToDelete.value = user || null
  showDeleteUser.value = !!user
}

const deleteUser = async () => {
  if (!userToDelete.value || !userToDelete.value.id) return
  try {
    const { data } = await apiClient.delete('/users', { params: { id: userToDelete.value.id } })
    if (data?.success) {
      showToast('Usuario eliminado correctamente', 'success')
      await loadUsers()
    }
  } catch (e) {
    console.error(e)
    const message = e?.response?.data?.message || e.message || 'No se pudo eliminar el usuario'
    showToast(message, 'error')
  } finally {
    showDeleteUser.value = false
    userToDelete.value = null
  }
}

const showToast = (text, type = 'info', duration = 2500) => {
  toast.text = text || ''
  toast.type = type
  toast.visible = true
  if (toast.timer) clearTimeout(toast.timer)
  toast.timer = setTimeout(() => { toast.visible = false; toast.timer = null }, duration)
}

onMounted(() => {
  window.addEventListener('resize', handleResize)
  loadUsers()
  try {
    const raw = localStorage.getItem('onoxfri_user')
    currentUser.value = raw ? JSON.parse(raw) : null
  } catch { currentUser.value = null }
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
})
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
  overflow-x: hidden;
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

@keyframes background-pulse {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.02); opacity: 0.85; }
}

.page-header { position: relative; z-index: 1; display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
.page-header h1 { margin: 0; font-family: 'Orbitron', monospace; font-size: 1.8rem; color: #ffffff; display: flex; align-items: center; gap: 12px; text-shadow: 0 0 8px rgba(255,255,255,.35); }

.users-grid, .permissions-section { position: relative; z-index: 1; }
.btn-add { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; box-shadow: 0 8px 24px rgba(138,43,226,0.25); transition: all .3s ease; }
.btn-add:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(138,43,226,0.35); }

.tabs { display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 2px solid rgba(138,43,226,0.3); }
.tab { background: transparent; border: none; color: #a89bb9; padding: 12px 20px; font-size: 1rem; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; border-bottom: 3px solid transparent; transition: all .3s ease; }
.tab:hover { color: #bd93ff; }
.tab.active { color: #ffffff; border-bottom-color: #8B5CF6; }

.content-section { position: relative; z-index: 1; }

/* Usuarios Grid */
.users-grid { display: flex; flex-direction: column; gap: 18px; max-width: 800px; }
.user-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 20px; display: flex; gap: 16px; align-items: flex-start; box-shadow: 0 10px 30px rgba(138,43,226,0.15); transition: all .3s ease; }
.user-card:hover { transform: translateY(-4px); box-shadow: 0 15px 40px rgba(138,43,226,0.25); }
.user-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #bd93ff; flex-shrink: 0; }
.user-info { flex: 1; }
.user-info h3 { margin: 0 0 8px 0; color: #ffffff; font-size: 1.1rem; }
.user-email, .user-username { margin: 4px 0; color: #a89bb9; font-size: 0.9rem; display: flex; align-items: center; gap: 6px; }
.user-meta { display: flex; gap: 10px; margin-top: 12px; flex-wrap: wrap; }
.badge { padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
.badge-super { background: linear-gradient(135deg, #FF6B6B, #FF8E53); color: #fff; }
.badge-gerente { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; }
.badge-asistente { background: linear-gradient(135deg, #00B4DB, #0083B0); color: #fff; }
.status { display: flex; align-items: center; gap: 4px; font-size: 0.85rem; color: #a89bb9; }
.status.active { color: #4ade80; }
.user-actions { display: flex; flex-direction: column; gap: 8px; }
.btn-icon { background: rgba(138,43,226,0.2); border: 1px solid rgba(189,147,255,0.3); color: #ffffff; width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all .2s ease; }
.btn-icon:hover { background: rgba(138,43,226,0.4); transform: scale(1.1); }

/* Modal (estilo consistente con Servicios.vue) */
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display: flex; align-items: center; justify-content: center; z-index: 1000; backdrop-filter: blur(4px); }
.modal { background: linear-gradient(180deg, rgba(18,0,30,0.95), rgba(10,0,20,0.95)); border: 2px solid rgba(138,43,226,0.35); border-radius: 18px; width: 90%; max-width: 600px; max-height: 90vh; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.5); }
.modal-small { max-width: 450px; }
.modal-header { padding: 20px; background: linear-gradient(135deg, rgba(189,147,255,0.15), rgba(138,43,226,0.15)); border-bottom: 1px solid rgba(138,43,226,0.3); display: flex; justify-content: space-between; align-items: center; }
.modal-header h3 { margin: 0; color: #ffffff; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
.btn-close { background: none; border: none; color: #ffffff; font-size: 1.5rem; cursor: pointer; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 8px; transition: background .2s ease; }
.btn-close:hover { background: rgba(255,255,255,0.1); }
.modal-body { padding: 24px; max-height: calc(90vh - 140px); overflow-y: auto; }

/* Formularios del modal */
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group label { color: #f0e1ff; font-size: 0.9rem; font-weight: 600; }
.form-group input, .form-group select, .form-group textarea { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; resize: vertical; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.form-group select option { background-color: #140024; color: #ffffff; }
.checkbox-group { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
.checkbox-inline { display: flex; align-items: center; gap: 8px; color: #f0e1ff; font-weight: 600; }

.modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
.btn-cancel { padding: 10px 20px; border: 1px solid rgba(189,147,255,0.35); background: transparent; color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all .2s ease; }
.btn-cancel:hover { background: rgba(189,147,255,0.1); }
.btn-save { padding: 10px 20px; border: none; background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all .2s ease; }
.btn-save:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(138,43,226,0.35); }

/* Actividad */
.activity-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.activity-header h2 { margin: 0; color: #ffffff; font-size: 1.4rem; display: flex; align-items: center; gap: 10px; }
.online-count { background: linear-gradient(135deg, #4ade80, #22c55e); color: #fff; padding: 6px 16px; border-radius: 20px; font-weight: 700; font-size: 0.9rem; }
.activity-grid { display: grid; gap: 16px; }
.activity-card { position: relative; background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 20px; display: flex; gap: 20px; box-shadow: 0 10px 30px rgba(138,43,226,0.15); }
.activity-user { display: flex; gap: 12px; align-items: center; min-width: 200px; }
.user-avatar-sm { width: 50px; height: 50px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #bd93ff; }
.activity-user h4 { margin: 0; color: #ffffff; font-size: 1rem; }
.role-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; font-weight: 700; margin-top: 4px; }
.activity-details { flex: 1; display: flex; flex-direction: column; gap: 8px; }
.activity-item { display: flex; align-items: center; gap: 8px; color: #a89bb9; font-size: 0.9rem; }
.activity-item i { color: #8B5CF6; }
.activity-item strong { color: #ffffff; }
.pulse-indicator { position: absolute; top: 20px; right: 20px; width: 12px; height: 12px; background: #4ade80; border-radius: 50%; animation: pulse 2s infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.2); } }

/* Permisos */
.permissions-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
.permission-card { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 20px; box-shadow: 0 10px 30px rgba(138,43,226,0.15); }
.permission-card.span-2 { grid-column: span 2; }
.permission-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid rgba(138,43,226,0.3); }
.permission-header h3 { margin: 0; color: #ffffff; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
.users-count { background: rgba(138,43,226,0.3); color: #bd93ff; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
.permissions-list { display: flex; flex-direction: column; gap: 12px; }
.permission-item { }
.checkbox-label { display: flex; align-items: flex-start; gap: 12px; cursor: pointer; padding: 12px; border-radius: 10px; border: 1px solid rgba(189,147,255,0.15); background: rgba(255,255,255,0.02); transition: all .2s ease; }
.checkbox-label:hover { background: rgba(189,147,255,0.06); border-color: rgba(189,147,255,0.3); }
.checkbox-label input[type="checkbox"] { display: none; }
.checkbox-custom { width: 20px; height: 20px; border: 2px solid rgba(189,147,255,0.5); border-radius: 4px; position: relative; flex-shrink: 0; transition: all .2s ease; }
.checkbox-label input[type="checkbox"]:checked + .checkbox-custom { background: linear-gradient(135deg, #4B0082, #8B5CF6); border-color: #8B5CF6; }
.checkbox-label input[type="checkbox"]:checked + .checkbox-custom::after { content: '✓'; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #fff; font-weight: bold; font-size: 14px; }
.permission-info { display: flex; gap: 12px; align-items: flex-start; flex: 1; }
.permission-info i { color: #8B5CF6; font-size: 1.2rem; margin-top: 2px; }
.permission-info strong { display: block; color: #ffffff; font-size: 0.95rem; margin-bottom: 4px; }
.permission-info p { margin: 0; color: #a89bb9; font-size: 0.85rem; line-height: 1.4; }

@media (max-width: 1100px) {
  .layout { grid-template-columns: 80px 1fr; }
  .users-grid { grid-template-columns: 1fr; }
  .permissions-grid { grid-template-columns: 1fr; }
}

/* Empty state large */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 24px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 18px; background: rgba(189,147,255,0.08); min-height: 45vh; text-align:center }
.empty-body i { font-size: 3rem; color:#bd93ff }
.empty-body .empty-title { font-weight: 800; color: #ffffff; font-size: 1.4rem; letter-spacing: .3px; }
.empty-body .empty-sub { font-size: 1.05rem; color: #c7b8e6; }

/* Toast notifications */
.users-toast { position: fixed; left: 50%; bottom: 20px; transform: translateX(-50%); background: rgba(20,0,35,0.95); border: 1px solid rgba(189,147,255,0.35); color: #fff; padding: 10px 16px; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,0.45); display: flex; align-items: center; gap: 8px; z-index: 3000; font-size: 0.9rem; }
.users-toast.success { border-color: rgba(34,197,94,0.7); }
.users-toast.error { border-color: rgba(248,113,113,0.8); }
.users-toast i { font-size: 1.1rem; }
.toast-fade-enter-active, .toast-fade-leave-active { transition: opacity .25s ease, transform .25s ease; }
.toast-fade-enter-from, .toast-fade-leave-to { opacity: 0; transform: translate(-50%, 10px); }
</style>