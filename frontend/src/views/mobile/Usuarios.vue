<template>
  <div class="mobile-layout">
    <main class="mobile-page">

    <!-- Header -->
    <div class="mobile-header">
      <button class="back-btn" @click="$router.back()">
        <i class="bi bi-arrow-left"></i>
      </button>
      <h1><i class="bi bi-people"></i> Usuarios</h1>
      <button class="btn-add-mobile" @click="openAddModal">
        <i class="bi bi-person-plus"></i>
      </button>
    </div>

    <!-- Empty State -->
    <div v-if="noUsers" class="empty-body">
      <i class="bi bi-people"></i>
      <div class="empty-title">Sé el primero en empezar</div>
      <div class="empty-sub">Aún no hay usuarios</div>
    </div>

    <!-- Tabs -->
    <div class="tabs-mobile" v-if="!noUsers">

      <button 
        class="tab-mobile" 
        :class="{ active: activeTab === 'usuarios' }"
        @click="activeTab = 'usuarios'"
      >
        <i class="bi bi-people-fill"></i>
        <span>Usuarios</span>
      </button>
      <button 
        class="tab-mobile" 
        :class="{ active: activeTab === 'actividad' }"
        @click="activeTab = 'actividad'"
      >
        <i class="bi bi-activity"></i>
        <span>Actividad</span>
      </button>
      <button 
        class="tab-mobile" 
        :class="{ active: activeTab === 'permisos' }"
        @click="activeTab = 'permisos'"
      >
        <i class="bi bi-shield-lock"></i>
        <span>Permisos</span>
      </button>
    </div>

    <!-- Tab: Usuarios -->
    <section v-if="!noUsers && activeTab === 'usuarios'" class="content-mobile">

      <div class="users-list">
        <div v-for="user in usuarios" :key="user.id" class="user-card-mobile">
          <div class="user-avatar-mobile">
            <i class="bi bi-person-circle"></i>
          </div>
          <div class="user-info-mobile">
            <h3>{{ user.nombre }} {{ user.apellido }}</h3>
            <p class="user-email-mobile"><i class="bi bi-envelope"></i> {{ user.email }}</p>
            <p class="user-username-mobile"><i class="bi bi-at"></i> {{ user.nombre_usuario }}</p>
            <div class="user-meta-mobile">
              <span class="badge-mobile" :class="getRoleBadgeClass(user.role)">{{ user.role }}</span>
              <span class="status-mobile" :class="{ active: user.is_active }">
                <i class="bi" :class="user.is_active ? 'bi-circle-fill' : 'bi-circle'"></i>
                {{ user.is_active ? 'Activo' : 'Inactivo' }}
              </span>
            </div>
          </div>
          <div class="user-actions-mobile">
            <button
              class="btn-icon-mobile"
              title="Editar usuario"
              @click="editUser(user)"
            >
              <i class="bi bi-pencil"></i>
            </button>
            <button
              class="btn-icon-mobile"
              :title="user.is_active ? 'Desactivar' : 'Activar'"
              @click="toggleUserStatus(user)"
            >
              <i class="bi" :class="user.is_active ? 'bi-person-slash' : 'bi-person-check'"></i>
            </button>
            <button
              class="btn-icon-mobile"
              title="Eliminar usuario"
              @click="confirmDeleteUser(user)"
            >
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Tab: Actividad en Vivo -->
    <section v-if="!noUsers && activeTab === 'actividad'" class="content-mobile">

      <div class="activity-header-mobile">
        <h2><i class="bi bi-broadcast"></i> Conectados</h2>
        <span class="online-badge">{{ usuariosOnline.length }}</span>
      </div>
      <div class="activity-list">
        <div v-for="activity in usuariosOnline" :key="activity.userId" class="activity-card-mobile">
          <div class="activity-top">
            <div class="activity-user-mobile">
              <div class="user-avatar-sm-mobile">
                <i class="bi bi-person-circle"></i>
              </div>
              <div>
                <h4>{{ activity.nombre }}</h4>
                <span class="role-badge-mobile" :class="getRoleBadgeClass(activity.role)">{{ activity.role }}</span>
              </div>
            </div>
            <div class="pulse-mobile"></div>
          </div>
          <div class="activity-details-mobile">
            <div class="activity-item-mobile">
              <i class="bi bi-window"></i>
              <span>{{ activity.currentTab }}</span>
            </div>
            <div class="activity-item-mobile">
              <i class="bi bi-clock"></i>
              <span>{{ activity.lastActivity }}</span>
            </div>
            <div class="activity-item-mobile">
              <i class="bi bi-geo-alt"></i>
              <span>{{ activity.ip }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Tab: Permisos por Rol -->
    <section v-if="!noUsers && activeTab === 'permisos'" class="content-mobile">

      <div class="permissions-mobile">
        <div v-for="role in roles" :key="role.id" class="permission-card-mobile" :class="{ 'span-2': role.id === 3 }">
          <div class="permission-header-mobile">
            <h3><i class="bi bi-shield-check"></i> {{ role.name }}</h3>
            <span class="users-count-mobile">{{ getUserCountByRole(role.name) }}</span>
          </div>
          <div class="permissions-list-mobile">
            <div v-for="perm in permisos" :key="perm.id" class="permission-item-mobile">
              <label class="checkbox-label-mobile">
                <input 
                  type="checkbox" 
                  :checked="hasPermission(role.id, perm.id)"
                  @change="togglePermission(role.id, perm.id)"
                />
                <span class="checkbox-custom-mobile"></span>
                <div class="permission-info-mobile">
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

    <!-- Modal Crear/Editar Usuario (compacto mobile) -->
    <div v-if="showAddUser" class="modal-overlay-mobile" @click.self="closeAddModal">
      <div class="modal-mobile">
        <div class="modal-header-mobile">
          <h3>
            <i :class="editMode ? 'bi bi-pencil-square' : 'bi bi-person-plus'"></i>
            {{ editMode ? 'Editar Usuario' : 'Nuevo Usuario' }}
          </h3>
        </div>
        <div class="modal-body-mobile">
          <form @submit.prevent="saveUser">
            <div class="form-row-mobile">
              <div class="form-group-mobile">
                <label>Nombre *</label>
                <input type="text" v-model="form.nombre" required />
              </div>
              <div class="form-group-mobile">
                <label>Apellido *</label>
                <input type="text" v-model="form.apellido" required />
              </div>
            </div>

            <div class="form-row-mobile">
              <div class="form-group-mobile">
                <label>Email *</label>
                <input type="email" v-model="form.email" required />
              </div>
              <div class="form-group-mobile">
                <label>Usuario *</label>
                <input type="text" v-model="form.nombre_usuario" required />
              </div>
            </div>

            <div class="form-row-mobile">
              <div class="form-group-mobile">
                <label>Contraseña *</label>
                <input type="password" v-model="form.password" :required="!editMode" />
              </div>
              <div class="form-group-mobile">
                <label>Rol *</label>
                <select v-model.number="form.role_id" required>
                  <option :value="r.id" v-for="r in roles" :key="r.id">{{ r.name }}</option>
                </select>
              </div>
            </div>

            <div class="form-group-mobile">
              <label>Empresa (opcional)</label>
              <input type="text" v-model="form.nombre_empresa" placeholder="Nombre de la empresa" />
            </div>

            <div class="form-row-mobile">
              <div class="form-group-mobile">
                <label>Dirección</label>
                <input type="text" v-model="form.direccion" placeholder="Dirección del usuario" />
              </div>
              <div class="form-group-mobile">
                <label>Teléfono</label>
                <input type="text" v-model="form.telefono" placeholder="Teléfono principal" />
              </div>
            </div>

            <div class="form-row-mobile">
              <div class="form-group-mobile">
                <label>Teléfono secundario</label>
                <input type="text" v-model="form.telefono_secundario" placeholder="Otro teléfono de contacto" />
              </div>
            </div>

            <div class="form-group-mobile">
              <label>Descripción del usuario</label>
              <input type="text" v-model="form.descripcion_usuario" placeholder="Notas o rol del usuario en la empresa" />
            </div>

            <div class="form-group-mobile">
              <label>Descripción de la empresa</label>
              <input type="text" v-model="form.descripcion_empresa" placeholder="Notas sobre la empresa asociada" />
            </div>

            <div class="form-group-mobile checkbox-line-mobile">
              <input id="chk-user-active-mobile" type="checkbox" v-model="form.is_active" />
              <label for="chk-user-active-mobile">Usuario activo</label>
            </div>

            <div class="modal-actions-mobile">
              <button type="button" class="btn-cancel-mobile" @click="closeAddModal">Cancelar</button>
              <button type="submit" class="btn-delete-mobile">
                <i class="bi bi-check-circle"></i>
                {{ editMode ? 'Actualizar' : 'Guardar' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    </main>
  </div>

  <!-- Modal Eliminar Usuario (versión compacta mobile) -->
  <div v-if="showDeleteUser" class="modal-overlay-mobile" @click.self="showDeleteUser = false">
    <div class="modal-mobile modal-small-mobile">
      <div class="modal-header-mobile danger">
        <h3><i class="bi bi-exclamation-triangle"></i> Confirmar</h3>
      </div>
      <div class="modal-body-mobile">
        <p>¿Eliminar al usuario <strong>{{ userToDelete?.nombre }} {{ userToDelete?.apellido }}</strong>?</p>
        <p class="warning-text-mobile">Esta acción no se puede deshacer.</p>
        <div class="modal-actions-mobile">
          <button class="btn-cancel-mobile" @click="showDeleteUser = false">Cancelar</button>
          <button class="btn-delete-mobile" @click="deleteUser">
            <i class="bi bi-trash"></i> Eliminar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import apiClient from '@/apiClient'

const activeTab = ref('usuarios')

const usuarios = ref([])
const currentUser = ref(null)
const showDeleteUser = ref(false)
const userToDelete = ref(null)
const showAddUser = ref(false)
const editMode = ref(false)
const editingId = ref(null)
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

const nonDemoUsers = computed(() => usuarios.value.filter(u => (u.email || '').toLowerCase() !== 'demo@onoxfri.local' && (u.nombre_usuario || '').toLowerCase() !== 'demo'))
const noUsers = computed(() => nonDemoUsers.value.length === 0)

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
  } catch {
    usuarios.value = []
  }
}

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
    ip: '-',
  }]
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

const saveUser = async () => {
  try {
    const payload = { ...form }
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
      closeAddModal()
    }
  } catch (e) {
    console.error(e)
  }
}

const toggleUserStatus = async (user) => {
  if (!user || !user.id) return
  const newStatus = user.is_active ? 0 : 1
  await apiClient.put('/users', {
    id: user.id,
    is_active: newStatus,
  }, { params: { id: user.id } })
    .then(() => {
      user.is_active = !!newStatus
    })
    .catch((e) => {
      console.error(e)
    })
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
      await loadUsers()
    }
  } catch (e) {
    console.error(e)
  } finally {
    showDeleteUser.value = false
    userToDelete.value = null
  }
}

onMounted(() => {
  loadUsers()
  try {
    const raw = localStorage.getItem('onoxfri_user')
    currentUser.value = raw ? JSON.parse(raw) : null
  } catch {
    currentUser.value = null
  }
})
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
  padding-bottom: 100px; /* espacio para la downbar */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  flex: 1;
}

.mobile-header { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #1a0033 0%, #0a001a 100%); padding: 16px; display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid rgba(138,43,226,0.3); box-shadow: 0 4px 20px rgba(138,43,226,0.2); }
.mobile-header h1 { margin: 0; font-size: 1.3rem; color: #ffffff; font-family: 'Orbitron', monospace; display: flex; align-items: center; gap: 8px; }
.back-btn { background: rgba(138,43,226,0.2); border: 1px solid rgba(189,147,255,0.3); color: #ffffff; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; cursor: pointer; }
.back-btn:active { background: rgba(138,43,226,0.4); }

.tabs-mobile { display: flex; gap: 8px; padding: 12px 16px; background: rgba(10,0,20,0.5); border-bottom: 2px solid rgba(138,43,226,0.2); overflow-x: auto; }
.tab-mobile { background: rgba(138,43,226,0.1); border: 1px solid rgba(189,147,255,0.2); color: #a89bb9; padding: 8px 16px; border-radius: 20px; font-size: 0.9rem; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap; transition: all .3s ease; }
.tab-mobile.active { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #ffffff; border-color: #8B5CF6; }

.content-mobile { padding: 16px; }

/* Usuarios */
.users-list { display: flex; flex-direction: column; gap: 12px; }
.user-card-mobile { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 1px solid rgba(138,43,226,0.35); border-radius: 14px; padding: 12px; display: grid; grid-template-columns: auto 1fr auto; gap: 10px; box-shadow: 0 4px 16px rgba(138,43,226,0.12); }
.user-avatar-mobile { width: 50px; height: 50px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #bd93ff; flex-shrink: 0; }
.user-info-mobile { flex: 1; }
.user-info-mobile h3 { margin: 0 0 6px 0; color: #ffffff; font-size: 1rem; }
.user-email-mobile, .user-username-mobile { margin: 3px 0; color: #a89bb9; font-size: 0.85rem; display: flex; align-items: center; gap: 4px; }
.user-meta-mobile { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.badge-mobile { padding: 3px 10px; border-radius: 16px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
.badge-super { background: linear-gradient(135deg, #FF6B6B, #FF8E53); color: #fff; }
.badge-gerente { background: linear-gradient(135deg, #4B0082, #6B1FA8); color: #fff; }
.badge-asistente { background: linear-gradient(135deg, #00B4DB, #0083B0); color: #fff; }
.status-mobile { display: flex; align-items: center; gap: 4px; font-size: 0.75rem; color: #a89bb9; }
.status-mobile.active { color: #4ade80; }

.user-actions-mobile { display: flex; flex-direction: column; gap: 6px; align-items: flex-end; justify-content: center; }
.btn-icon-mobile { width: 30px; height: 30px; border-radius: 8px; border: 1px solid rgba(189,147,255,0.3); background: rgba(138,43,226,0.15); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; cursor: pointer; }
.btn-icon-mobile:active { background: rgba(138,43,226,0.35); }

/* Actividad */
.activity-header-mobile { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.activity-header-mobile h2 { margin: 0; color: #ffffff; font-size: 1rem; display: flex; align-items: center; gap: 6px; }
.online-badge { background: linear-gradient(135deg, #4ade80, #22c55e); color: #fff; padding: 3px 10px; border-radius: 14px; font-weight: 600; font-size: 0.75rem; }
.activity-list { display: flex; flex-direction: column; gap: 8px; }
.activity-card-mobile { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 1px solid rgba(138,43,226,0.35); border-radius: 14px; padding: 10px 12px; box-shadow: 0 4px 16px rgba(138,43,226,0.12); }
.activity-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
.activity-user-mobile { display: flex; gap: 8px; align-items: center; }
.user-avatar-sm-mobile { width: 32px; height: 32px; background: linear-gradient(135deg, rgba(138,43,226,0.3), rgba(189,147,255,0.2)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: #bd93ff; }
.activity-user-mobile h4 { margin: 0; color: #ffffff; font-size: 0.9rem; }
.role-badge-mobile { display: inline-block; padding: 1px 6px; border-radius: 10px; font-size: 0.6rem; font-weight: 600; margin-top: 2px; }
.pulse-mobile { width: 8px; height: 8px; background: #4ade80; border-radius: 50%; animation: pulse-anim 2s infinite; }
@keyframes pulse-anim { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.6; transform: scale(1.15); } }
.activity-details-mobile { display: flex; flex-direction: column; gap: 4px; }
.activity-item-mobile { display: flex; align-items: center; gap: 6px; color: #a89bb9; font-size: 0.8rem; }
.activity-item-mobile i { color: #8B5CF6; font-size: 0.85rem; }

/* Permisos */
.permissions-mobile { display: grid; grid-template-columns: 1fr; gap: 12px; }
.permission-card-mobile { background: linear-gradient(180deg, rgba(18,0,30,0.85), rgba(10,0,20,0.85)); border: 2px solid rgba(138,43,226,0.35); border-radius: 16px; padding: 16px; box-shadow: 0 8px 24px rgba(138,43,226,0.15); }
.permission-card-mobile.span-2 { grid-column: span 2; }
.permission-header-mobile { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid rgba(138,43,226,0.3); }
.permission-header-mobile h3 { margin: 0; color: #ffffff; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; }
.users-count-mobile { background: rgba(138,43,226,0.3); color: #bd93ff; padding: 4px 10px; border-radius: 16px; font-size: 0.75rem; font-weight: 600; }
.permissions-list-mobile { display: flex; flex-direction: column; gap: 10px; }
.permission-item-mobile { }
.checkbox-label-mobile { display: flex; align-items: flex-start; gap: 10px; cursor: pointer; padding: 10px; border-radius: 10px; border: 1px solid rgba(189,147,255,0.15); background: rgba(255,255,255,0.02); transition: all .2s ease; }
.checkbox-label-mobile:active { background: rgba(189,147,255,0.06); border-color: rgba(189,147,255,0.3); }
.checkbox-label-mobile input[type="checkbox"] { display: none; }
.checkbox-custom-mobile { width: 18px; height: 18px; border: 2px solid rgba(189,147,255,0.5); border-radius: 4px; position: relative; flex-shrink: 0; transition: all .2s ease; }
.checkbox-label-mobile input[type="checkbox"]:checked + .checkbox-custom-mobile { background: linear-gradient(135deg, #4B0082, #8B5CF6); border-color: #8B5CF6; }
.checkbox-label-mobile input[type="checkbox"]:checked + .checkbox-custom-mobile::after { content: '✓'; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #fff; font-weight: bold; font-size: 12px; }
.permission-info-mobile { display: flex; gap: 10px; align-items: flex-start; flex: 1; }
.permission-info-mobile i { color: #8B5CF6; font-size: 1.1rem; margin-top: 2px; }
.permission-info-mobile strong { display: block; color: #ffffff; font-size: 0.9rem; margin-bottom: 3px; }
.permission-info-mobile p { margin: 0; color: #a89bb9; font-size: 0.8rem; line-height: 1.3; }

/* Empty state unified */
.empty-body { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px; padding: 60px 20px; border: 2px dashed rgba(138,43,226,0.35); border-radius: 16px; background: rgba(189,147,255,0.08); min-height: 50vh; text-align:center }
.empty-body i { font-size: 2.6rem; color:#bd93ff }
.empty-title { font-weight: 800; color: #ffffff; font-size: 1.3rem; }
.empty-sub { font-size: 1rem; color: #c7b8e6; }

/* Modal compacto mobile */
.modal-overlay-mobile { position: fixed; inset: 0; background: rgba(0,0,0,0.75); display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px; }
.modal-mobile { background: linear-gradient(180deg, rgba(18,0,30,0.96), rgba(10,0,20,0.96)); border: 1px solid rgba(138,43,226,0.5); border-radius: 14px; width: 100%; max-width: 380px; max-height: 80vh; overflow: hidden; box-shadow: 0 16px 40px rgba(0,0,0,0.6); box-sizing: border-box; }
.modal-small-mobile { max-width: 360px; }
.modal-header-mobile { padding: 12px 14px; background: linear-gradient(135deg, rgba(189,147,255,0.15), rgba(138,43,226,0.15)); border-bottom: 1px solid rgba(138,43,226,0.4); display: flex; align-items: center; justify-content: space-between; }
.modal-header-mobile.danger { background: linear-gradient(135deg, rgba(255,128,116,0.2), rgba(255,80,60,0.2)); }
.modal-header-mobile h3 { margin: 0; color: #ffffff; font-size: 1rem; display: flex; align-items: center; gap: 8px; }
.modal-body-mobile {
  padding: 14px;
  font-size: 0.9rem;
  color: #e5dff9;
  max-height: calc(80vh - 70px); /* altura interna del modal (resta header + paddings) */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
}
.warning-text-mobile { color: #ff8074; font-size: 0.8rem; margin-top: 6px; }
.modal-actions-mobile { display: flex; gap: 8px; margin-top: 14px; }
.btn-cancel-mobile, .btn-delete-mobile { flex: 1; padding: 8px 10px; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
.btn-cancel-mobile { border: 1px solid rgba(189,147,255,0.5); background: transparent; color: #ffffff; }
.btn-delete-mobile { border: none; background: linear-gradient(135deg, #ff5040, #ff8074); color: #ffffff; }

.btn-add-mobile { background: linear-gradient(135deg, #4B0082, #6B1FA8); color:#fff; border:none; width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:1.2rem; box-shadow:0 6px 18px rgba(138,43,226,0.35); }
.btn-add-mobile:active { transform: scale(0.95); }

.form-row-mobile { display:grid; grid-template-columns: 1fr; gap:10px; margin-bottom:10px; width:100%; }
.form-group-mobile { display:flex; flex-direction:column; gap:4px; }
.form-group-mobile label { color:#f0e1ff; font-size:0.8rem; font-weight:600; }
.form-group-mobile input,
.form-group-mobile select { padding:8px 10px; border-radius:8px; border:1px solid rgba(189,147,255,0.35); background:rgba(255,255,255,0.04); color:#fff; font-size:0.85rem; box-sizing:border-box; width:100%; }
.checkbox-line-mobile { flex-direction:row; align-items:center; gap:8px; margin-top:6px; }
</style>