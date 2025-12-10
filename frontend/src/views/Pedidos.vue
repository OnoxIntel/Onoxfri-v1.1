<template>
  <component :is="currentComponent" v-if="isMobile" />
  <div v-else class="layout">
    <Sidebar />
    <main class="page">
      <div class="page-header">
        <h1 class="page-title"><i class="bi bi-bag-check"></i> Pedidos</h1>
        <div class="header-actions">
          <div class="search-box" v-if="pedidos.length > 0">
            <i class="bi bi-search"></i>
            <input type="text" v-model="searchQuery" placeholder="Buscar pedido..." />
          </div>
          <button class="btn-add" @click="openModal()">
            <i class="bi bi-plus-circle"></i> Nuevo Pedido
          </button>
        </div>
      </div>

      <section class="table-section">
        <div v-if="filtered.length > 0" class="card">
          <div class="card-header">
            <h3><i class="bi bi-table"></i> Lista de Pedidos</h3>
          </div>
          <div class="card-body">
            <div class="table-container">
              <table class="providers-table">
                <thead>
                  <tr>
                    <th>Código</th>
                    <th>Servicio</th>
                    <th>Cliente</th>
                    <th>Proveedor</th>
                    <th>Fecha Pedido</th>
                    <th>Fecha Entrega</th>
                    <th>Tipo</th>
                    <th>Precio</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="p in filtered" :key="p.id">
                    <td>{{ p.codigoServicio }}</td>
                    <td class="order-service">
                      <i class="bi bi-box"></i>
                      {{ p.servicio }}</td>
                    <td>{{ p.cliente || '\u2014' }}</td>
                    <td>{{ p.proveedor || '\u2014' }}</td>
                    <td>{{ p.fechaPedido }}</td>
                    <td>{{ p.fechaEntrega }}</td>
                    <td>{{ p.tipoNombre || '\u2014' }}</td>
                    <td>${{ Number(p.precioUnitario).toFixed(2) }}</td>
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
          <i class="bi bi-bag-check"></i>
          <div class="empty-title">Sé el primero en registrar un pedido</div>
          <div class="empty-sub">Crea tu primer pedido para comenzar</div>
        </div>
      </section>

      <!-- Modal Crear/Editar Pedido -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3><i :class="editMode ? 'bi bi-pencil' : 'bi bi-plus-circle'"></i> {{ editMode ? 'Editar Pedido' : 'Nuevo Pedido' }}</h3>
            <button class="btn-close" @click="closeModal"><i class="bi bi-x"></i></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="save">
              <div class="form-row">
                <div class="form-group">
                  <label>Servicio (nombre) *</label>
                  <select v-model="form.serviceId" @change="onServiceChange" required>
                    <option disabled value="">Selecciona un servicio</option>
                    <option v-for="s in services" :key="s.id" :value="s.id">
                      {{ s.nombre }}
                    </option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Código de Servicio *</label>
                  <input type="text" v-model="form.codigoServicio" readonly />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Nombre del Cliente</label>
                  <select v-model="form.clienteId" @change="onClienteChange">
                    <option disabled value="">Selecciona un cliente</option>
                    <option v-for="c in customers" :key="c.id" :value="c.id">
                      {{ c.nombre }} {{ c.apellido }} - {{ c.cedula }}
                    </option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Nombre del Proveedor</label>
                  <select v-model="form.proveedorId" @change="onProveedorChange">
                    <option disabled value="">Selecciona un proveedor</option>
                    <option v-for="p in providers" :key="p.id" :value="p.id">
                      {{ p.nombre }}
                    </option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Fecha del Pedido</label>
                  <input type="date" v-model="form.fechaPedido" />
                </div>
                <div class="form-group">
                  <label>Fecha de Entrega</label>
                  <input type="date" v-model="form.fechaEntrega" />
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Tipo</label>
                  <select v-model="form.tipoId">
                    <option disabled value="">Selecciona un tipo</option>
                    <option v-for="t in tipos" :key="t.id" :value="t.id">
                      {{ t.nombre }}
                    </option>
                  </select>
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

      <!-- Modal Eliminar Pedido -->
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-small">
          <div class="modal-header danger">
            <h3><i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación</h3>
          </div>
          <div class="modal-body">
            <p>¿Eliminar el pedido de <strong>{{ toDelete?.servicio }}</strong>?</p>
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

const MobilePedidos = defineAsyncComponent(() => import('./mobile/Pedidos.vue'))

const isMobile = ref(window.innerWidth <= 992)
const currentComponent = computed(() => isMobile.value ? MobilePedidos : null)
window.addEventListener('resize', () => { isMobile.value = window.innerWidth <= 992 })

const pedidos = ref([])
const services = ref([])
const providers = ref([])
const customers = ref([])
const tipos = ref([])
const searchQuery = ref('')
const showModal = ref(false)
const showDeleteModal = ref(false)
const editMode = ref(false)
const toDelete = ref(null)
const form = reactive({
  id: null,
  tipoId: null,
  tipoNombre: '',
  serviceId: '',
  clienteId: '',
  proveedorId: '',
  codigoServicio: '',
  servicio: '',
  fechaPedido: '',
  precioUnitario: 0,
  cliente: '',
  proveedor: '',
  fechaEntrega: '',
  activo: true,
})

const filtered = computed(() => {
  if (!searchQuery.value) return pedidos.value
  const q = searchQuery.value.toLowerCase()
  return pedidos.value.filter(p =>
    (p.servicio || '').toLowerCase().includes(q) ||
    (p.cliente || '').toLowerCase().includes(q) ||
    (p.proveedor || '').toLowerCase().includes(q) ||
    (p.codigoServicio || '').toLowerCase().includes(q)
  )
})

const load = async () => {
  try {
    const { data } = await apiClient.get('/pedidos')
    const rows = data && data.success ? (data.data || []) : []
    pedidos.value = rows.map(r => {
      // Precio base desde la BD
      let precio = Number(r.precio_unitario || 0)
      // Si ya tenemos servicios cargados, forzamos el precio desde products/services
      const svc = services.value.find(s => s.id === r.service_id)
      if (svc && typeof svc.precio !== 'undefined') {
        precio = Number(svc.precio || 0)
      }
      const cantidad = Number(r.cantidad || 0)
      return {
        id: r.id,
        tipoId: r.tipo_id ?? null,
        tipoNombre: r.tipo_nombre || '',
        serviceId: r.service_id,
        clienteId: null,
        proveedorId: null,
        codigoServicio: r.service_codigo || '',
        servicio: r.service_nombre || '',
        fechaPedido: r.fecha_pedido || '',
        precioUnitario: precio,
        cliente: r.cliente_nombre || '',
        proveedor: r.proveedor_nombre || '',
        fechaEntrega: r.fecha_entrega || '',
        activo: true,
      }
    })
  } catch {
    pedidos.value = []
  }
}

const loadLookups = async () => {
  try {
    const [servicesRes, providersRes, customersRes, tiposRes] = await Promise.all([
      apiClient.get('/services'),
      apiClient.get('/providers'),
      apiClient.get('/clientes'),
      apiClient.get('/tipos_movimiento'),
    ])

    const servicesRows = servicesRes.data && servicesRes.data.success ? (servicesRes.data.data || []) : []
    services.value = servicesRows.map(r => ({
      id: r.id,
      codigo: r.codigo,
      nombre: r.nombre,
      precio: r.precio,
    }))

    const providersRows = providersRes.data && providersRes.data.success ? (providersRes.data.data || []) : []
    providers.value = providersRows.map(r => ({
      id: r.id,
      nombre: r.name,
    }))

    const customersRows = customersRes.data && customersRes.data.success ? (customersRes.data.data || []) : []
    customers.value = customersRows.map(r => ({
      id: r.id,
      nombre: r.nombre,
      apellido: r.apellido,
      cedula: r.cedula,
    }))
    const tiposRows = tiposRes.data && tiposRes.data.success ? (tiposRes.data.data || []) : []
    tipos.value = tiposRows.map(r => ({ id: r.id, nombre: r.nombre }))
  } catch {
    services.value = []
    providers.value = []
    customers.value = []
  }
}

const onServiceChange = () => {
  const selected = services.value.find(s => s.id === form.serviceId)
  if (selected) {
    form.codigoServicio = selected.codigo || ''
    form.servicio = selected.nombre || ''
    form.precioUnitario = Number(selected.precio || 0)
  } else {
    form.codigoServicio = ''
    form.servicio = ''
    form.precioUnitario = 0
  }
}

const onClienteChange = () => {
  const selected = customers.value.find(c => c.id === form.clienteId)
  form.cliente = selected
    ? `${selected.nombre} ${selected.apellido} - ${selected.cedula}`
    : ''
}

const onProveedorChange = () => {
  const selected = providers.value.find(p => p.id === form.proveedorId)
  form.proveedor = selected ? selected.nombre : ''
}

const prefillClienteProveedorFromNames = () => {
  if (!form.clienteId && form.cliente) {
    const foundCliente = customers.value.find(c => {
      const label = `${c.nombre} ${c.apellido} - ${c.cedula}`
      return label === form.cliente
    })
    if (foundCliente) {
      form.clienteId = foundCliente.id
    }
  }

  if (!form.proveedorId && form.proveedor) {
    const foundProv = providers.value.find(p => p.nombre === form.proveedor)
    if (foundProv) {
      form.proveedorId = foundProv.id
    }
  }
}

const openModal = (p = null) => {
  if (p) {
    editMode.value = true
    Object.assign(form, { ...p })
    prefillClienteProveedorFromNames()
    // Recalcular precioUnitario a partir del servicio seleccionado
    onServiceChange()
  } else {
    editMode.value = false
    Object.assign(form, {
      id: null,
      tipoId: null,
      tipoNombre: '',
      serviceId: '',
      clienteId: '',
      proveedorId: '',
      codigoServicio: '',
      servicio: '',
      fechaPedido: '',
      precioUnitario: 0,
      cliente: '',
      proveedor: '',
      fechaEntrega: '',
      activo: true,
    })
    // Asegurar que el precioUnitario quede en 0 hasta seleccionar servicio
    onServiceChange()
  }
  showModal.value = true
}
const closeModal = () => { showModal.value = false }

const save = async () => {
  const payload = {
    company_id: 1,
    service_id: form.serviceId,
    tipo_id: form.tipoId || null,
    cliente_nombre: form.cliente,
    proveedor_nombre: form.proveedor,
    fecha_pedido: form.fechaPedido || null,
    fecha_entrega: form.fechaEntrega || null,
    precio_unitario: form.precioUnitario || 0,
    notas: null,
  }

  try {
    if (editMode.value && form.id) {
      await apiClient.post('/pedidos/update.php', payload, { params: { id: form.id } })
    } else {
      await apiClient.post('/pedidos/create.php', payload)
    }
    await load()
    closeModal()
  } catch {
    // manejar error si se requiere
  }
}

const confirmDelete = (p) => { toDelete.value = p; showDeleteModal.value = true }
const remove = async () => {
  try {
    await apiClient.delete('/pedidos/delete.php', { params: { id: toDelete.value.id } })
    await load()
  } catch {
    // manejar error si se requiere
  } finally {
    showDeleteModal.value = false
  }
}

onMounted(async () => {
  // Primero cargamos servicios/proveedores/clientes para tener precios y nombres
  await loadLookups()
  // Luego cargamos pedidos y recalculamos precioUnitario desde el servicio
  await load()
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
.providers-table th { padding: 8px 10px; text-align: left; color: #f0e1ff; font-weight: 700; font-size: 0.8rem; border-bottom: 2px solid rgba(138,43,226,0.3); }
.providers-table td { padding: 8px 10px; color: #ffffff; font-size: 0.8rem; border-bottom: 1px solid rgba(189,147,255,0.15); }
.provider-name { display: flex; align-items: center; gap: 8px; font-weight: 600; }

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
.form-group input, .form-group select { padding: 10px 14px; border: 1px solid rgba(189,147,255,0.25); background: rgba(20,0,35,0.85); border-radius: 8px; color: #ffffff; font-size: 0.9rem; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: rgba(189,147,255,0.5); background: rgba(20,0,35,0.95); }
.form-group select { appearance: none; -webkit-appearance: none; -moz-appearance: none; }
.form-group select option { background-color: #140024; color: #ffffff; }
.checkbox-group { display: flex; align-items: center; gap: 8px; margin-top: 8px; }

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
